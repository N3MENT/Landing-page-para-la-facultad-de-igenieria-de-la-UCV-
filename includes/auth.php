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
    
    // En producción remota (Supabase / BD relacional) usar handler de sesión
    // persistente; en local, archivos (comportamiento tradicional Apache).
    $isProduction = RepositoryFactory::isRemote();
    // Detrás del proxy de Vercel el TLS termina en el borde
    $https_fwd = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https';
    $secure = $https_fwd ||
              (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
              ($_SERVER['SERVER_PORT'] ?? 80) == 443;
    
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
            $expira = isset($data['expira_en']) ? (int)$data['expira_en'] : 0;
            if ($expira > time()) {
                return $data['data'] ?? '';
            }
            // Sesión expirada: eliminarla de inmediato
            if (method_exists($repository, 'deleteKey')) {
                $repository->deleteKey("session_$id");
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
        // Eliminar la fila completa de la sesión (Supabase / BD / JSON)
        if (method_exists($repository, 'deleteKey')) {
            return $repository->deleteKey("session_$id");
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
        // Limpieza de sesiones expiradas (si el repositorio la soporta).
        // Si no, la expiración se valida en session_read() al recuperar.
        if (method_exists($repository, 'gcSessions')) {
            $repository->gcSessions((int)$maxLifetime);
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
        // Peticiones de API / AJAX: responder JSON 401 en vez de redirigir
        // (una redirección desde fetch() rompe el manejo de errores del admin).
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $esApi = (strpos($uri, '/api/') === 0)
            || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
        if ($esApi) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Sesión expirada. Inicie sesión nuevamente.']);
            exit;
        }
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

    // Override desde el repositorio (Supabase / BD): permite cambiar la
    // contraseña desde el panel admin sin tocar config.php en producción.
    global $repository;
    if ($repository) {
        try {
            $cred = $repository->read('credenciales');
            if (is_array($cred)) {
                // read() puede devolver lista positional o asociativo
                if (isset($cred[0]) && is_array($cred[0])) {
                    $cred = $cred[0];
                }
                if (!empty($cred['usuario'])) $adminUser = (string)$cred['usuario'];
                if (!empty($cred['pass_hash'])) $adminPassHash = (string)$cred['pass_hash'];
            }
        } catch (Exception $e) {
            error_log('admin_login read credenciales: ' . $e->getMessage());
        }
    }

    if ($usuario !== $adminUser) {
        security_log("Intento de login con usuario inválido: $usuario", 'WARNING');
        return false;
    }
    
    if (!password_verify($clave, $adminPassHash)) {
        security_log("Intento de login con contraseña inválida para usuario: $usuario", 'WARNING');
        return false;
    }
    
    // Login exitoso
    // Regenerar el ID de sesión (mitiga Session Fixation)
    if (session_id() !== '') {
        @session_regenerate_id(true);
    }
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_user'] = $usuario;
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['admin_last_regenerate'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    
    // Guardar en el repositorio también para serverless (solo en modo remoto;
    // en local las sesiones viven en archivos y no hay que duplicarlas)
    global $repository;
    if (RepositoryFactory::isRemote() && $repository && method_exists($repository, 'write')) {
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

    // Eliminar la sesión del repositorio remoto (Supabase / BD)
    global $repository;
    if (RepositoryFactory::isRemote() && $repository) {
        try {
            if (method_exists($repository, 'deleteKey')) {
                $repository->deleteKey("session_$sessionId");
            } else {
                $repository->write("session_$sessionId", ['data' => '', 'expira_en' => 0]);
            }
        } catch (Exception $e) {
            error_log('admin_logout: ' . $e->getMessage());
        }
    }

    session_unset();
    // Usar session_destroy nativo de PHP
    \session_destroy();
    // Limpiar cookie de sesión también
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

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
    $isProduction = RepositoryFactory::isRemote();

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