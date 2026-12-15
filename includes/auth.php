<?php
/**
 * Capa de Seguridad y Middleware de Autenticación
 * Facultad de Ingeniería UCV
 */

if (!defined('SESSION_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/error_handler.php';

/**
 * Iniciar sesión de forma segura si no está activa
 */
function secure_session_start() {
    if (session_id() === '') {
        // Configuraciones de seguridad para cookies de sesión
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
        @session_set_cookie_params(array(
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
        @session_name(SESSION_NAME);
        @session_start();
    }
}

/**
 * Validar que el usuario sea administrador autenticado
 */
function require_admin() {
    secure_session_start();

    // Evitar caché del navegador en el panel: siempre mostrar datos frescos
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (empty($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
        header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
        exit;
    }

    // Regenerar ID de sesión periódicamente para prevenir session fixation (cada 30 min)
    $now = time();
    $last_regen = isset($_SESSION['admin_last_regenerate']) ? $_SESSION['admin_last_regenerate'] : 0;
    if (($now - $last_regen) > 1800) {
        @session_regenerate_id(true);
        $_SESSION['admin_last_regenerate'] = $now;
    }

    // Control de tiempo de inactividad (TTL)
    $last_activity = isset($_SESSION['admin_last_activity']) ? $_SESSION['admin_last_activity'] : $now;
    if (($now - $last_activity) > SESSION_TTL) {
        session_unset();
        session_destroy();
        header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php?timeout=1');
        exit;
    }
    $_SESSION['admin_last_activity'] = $now;
}

/**
 * Generar token CSRF único por sesión
 */
function csrf_token() {
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = function_exists('random_bytes') ? bin2hex(random_bytes(32)) : md5(uniqid(mt_rand(), true));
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
 */
function security_log($message, $level = 'INFO') {
    $date = date('Y-m-d H:i:s');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'UNKNOWN';
    $user = isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : 'guest';
    $log_line = sprintf("[%s] [%s] IP: %s | User: %s | %s\n", $date, $level, $ip, $user, $message);
    
    $log_file = defined('DATA_DIR') ? DATA_DIR . 'security.log' : dirname(__FILE__) . '/../data/security.log';
    @error_log($log_line, 3, $log_file);
}
?>
