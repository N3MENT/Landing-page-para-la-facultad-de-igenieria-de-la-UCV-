<?php
/**
 * Capa de Seguridad y Middleware de Autenticación - Serverless Ready
 * Facultad de Ingeniería UCV
 * 
 * Soporta:
 * - Sesiones en archivo (desarrollo local)
 * - Sesiones en Base de Datos (producción serverless/Vercel)
 * - Vercel KV (Redis) opcional para sesiones distribuidas
 */

if (!defined('SESSION_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/error_handler.php';
require_once dirname(__FILE__) . '/repository.php';

global $repository;

/**
 * Iniciar sesión de forma segura
 * En serverless usa DB/KV, en local usa archivos
 */
function secure_session_start() {
    if (session_id() !== '') return;
    
    $isProduction = defined('USE_DATABASE') && USE_DATABASE === true;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
    
    if ($isProduction && function_exists('session_set_save_handler')) {
        // Usar handler personalizado para DB en producción
        session_set_save_handler(
            'session_open',
            'session_close',
            'session_read',
            'session_write',
            'session_destroy_handler',
            'session_gc_handler'
        );
        register_shutdown_function('session_write_close');
    }
    
    @session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    @session_name(SESSION_NAME);
    @session_start();
}

/**
 * Handlers de sesión para Base de Datos (serverless)
 */
function session_open($savePath, $sessionName) {
    global $repository;
    return $repository !== null;
}

function session_close() {
    return true;
}

function session_read($id) {
    global $repository;
    if (!$repository) return '';
    
    try {
        $row = $repository->read("session_$id");
        if (!empty($row) && is_array($row)) {
            $data = $row[0] ?? $row;
            if (isset($data['data']) && $data['expira_en'] > time()) {
                return $data['data'];
            }
        }
    } catch (Exception $e) {
        error_log('Session read error: ' . $e->getMessage());
    }
    return '';
}

function session_write($id, $data) {
    global $repository;
    if (!$repository) return false;
    
    try {
        $expira = time() + (defined('SESSION_TTL') ? SESSION_TTL : 3600);
        $payload = [
            'data' => $data,
            'expira_en' => $expira,
            'actualizado_en' => time(),
        ];
        return $repository->write("session_$id", $payload);
    } catch (Exception $e) {
        error_log('Session write error: ' . $e->getMessage());
        return false;
    }
}

function session_destroy_handler($id) {
    global $repository;
    if (!$repository) return false;
    
    try {
        // Usar delete con índice 0 ya que es clave única
        $pdo = $repository instanceof DbRepository ? $repository : null;
        if ($pdo && method_exists($pdo, 'getConnection')) {
            $conn = $pdo->getConnection();
            if ($conn) {
                $stmt = $conn->prepare("DELETE FROM admin_sessions WHERE id = :id");
                $stmt->execute([':id' => $id]);
                return true;
            }
        }
        // Fallback: escribir datos vacíos con expiración pasada
        return $repository->write("session_$id", ['data' => '', 'expira_en' => 0]);
    } catch (Exception $e) {
        error_log('Session destroy error: ' . $e->getMessage());
        return false;
    }
}

function session_gc_handler($maxLifetime) {
    global $repository;
    if (!$repository) return true;
    
    try {
        $pdo = $repository instanceof DbRepository ? $repository : null;
        if ($pdo && method_exists($pdo, 'getConnection')) {
            $conn = $pdo->getConnection();
            if ($conn) {
                $stmt = $conn->prepare("DELETE FROM admin_sessions WHERE expira_en < :now");
                $stmt->execute([':now' => time()]);
                return true;
            }
        }
    } catch (Exception $e) {
        error_log('Session GC error: ' . $e->getMessage());
    }
    return true;
}

/**
 * Validar que el usuario sea administrador autenticado
 */
function require_admin() {
    secure_session_start();

    // Evitar caché del navegador en el panel
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (empty($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
        $loginUrl = rtrim(BASE_URL, '/') . '/admin/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }

    // Regenerar ID de sesión periódicamente (cada 30 min)
    $now = time();
    $last_regen = isset($_SESSION['admin_last_regenerate']) ? $_SESSION['admin_last_regenerate'] : 0;
    if (($now - $last_regen) > 1800) {
        @session_regenerate_id(true);
        $_SESSION['admin_last_regenerate'] = $now;
    }

    // Control de tiempo de inactividad (TTL)
    $last_activity = isset($_SESSION['admin_last_activity']) ? $_SESSION['admin_last_activity'] : $now;
    if (($now - $last_activity) > (defined('SESSION_TTL') ? SESSION_TTL : 3600)) {
        session_unset();
        session_destroy();
        $loginUrl = rtrim(BASE_URL, '/') . '/admin/login.php?timeout=1';
        header('Location: ' . $loginUrl);
        exit;
    }
    $_SESSION['admin_last_activity'] = $now;
}

/**
 * Login de administrador - crea sesión en DB
 */
function admin_login($usuario, $clave) {
    secure_session_start();
    
    // Verificar credenciales (desde config.php o DB)
    $adminUser = defined('ADMIN_USER') ? ADMIN_USER : 'admin';
    $adminPassHash = defined('ADMIN_PASS_HASH') ? ADMIN_PASS_HASH : '';
    
    if ($usuario !== $adminUser) {
        security_log("Intento de login con usuario inválido: $usuario", 'WARNING');
        return false;
    }
    
    if (!password_verify($clave, $adminPassHash)) {
        security_log("Intento de login con contraseña inválida para usuario: $usuario", 'WARNING');
        return false;
    }
    
    // Login exitoso
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_user'] = $usuario;
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['admin_last_regenerate'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    
    // Guardar en DB también para serverless
    global $repository;
    if ($repository && method_exists($repository, 'write')) {
        $sessionId = session_id();
        $repository->write("session_$sessionId", [
            'data' => session_encode(),
            'expira_en' => time() + (defined('SESSION_TTL') ? SESSION_TTL : 3600),
            'actualizado_en' => time(),
            'usuario' => $usuario,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        ]);
    }
    
    security_log("Login exitoso: $usuario", 'INFO');
    return true;
}

/**
 * Logout de administrador
 */
function admin_logout() {
    secure_session_start();
    $usuario = $_SESSION['admin_user'] ?? 'unknown';
    $sessionId = session_id();
    
    // Eliminar de DB
    global $repository;
    if ($repository && method_exists($repository, 'write')) {
        $repository->write("session_$sessionId", ['data' => '', 'expira_en' => 0]);
    }
    
    session_unset();
    // Usar session_destroy nativo de PHP
    \session_destroy();
    
    security_log("Logout: $usuario", 'INFO');
}

/**
 * Generar token CSRF único por sesión
 */
function csrf_token() {
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF recibido por POST
 */
function csrf_verify($token) {
    secure_session_start();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Alias de compatibilidad
 */
function verificarCsrf($token) {
    return csrf_verify($token);
}

function csrfToken() {
    return csrf_token();
}

/**
 * Alias de compatibilidad - redirige al nuevo require_admin()
 */
function requiereAdmin() {
    require_admin();
}

/**
 * Registrar eventos de seguridad en log dedicado
 * En producción usa DB, en local usa archivo
 */
function security_log($message, $level = 'INFO') {
    $date = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $user = isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : 'guest';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $log_line = sprintf("[%s] [%s] IP: %s | User: %s | %s\n", $date, $level, $ip, $user, $message);
    
    global $repository;
    $isProduction = defined('USE_DATABASE') && USE_DATABASE === true;
    
    if ($isProduction && $repository && method_exists($repository, 'append')) {
        try {
            $repository->append('security_logs', [
                'nivel' => $level,
                'mensaje' => $message,
                'ip' => $ip,
                'usuario' => $user,
                'user_agent' => $ua,
                'creado_en' => $date,
            ]);
            return;
        } catch (Exception $e) {
            // Fallback a archivo
        }
    }
    
    // Fallback: archivo local
    $log_file = defined('DATA_DIR') ? DATA_DIR . 'security.log' : dirname(__FILE__) . '/../data/security.log';
    @error_log($log_line, 3, $log_file);
}