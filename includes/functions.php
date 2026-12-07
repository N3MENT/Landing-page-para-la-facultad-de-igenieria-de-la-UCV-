<?php
// Funciones auxiliares - PHP 5.2/5.3 compatible

require_once dirname(__FILE__) . '/storage.php';

function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function placeholder($clave) {
    global $CONTENIDO;
    if (isset($CONTENIDO[$clave])) {
        return h($CONTENIDO[$clave]);
    }
    return h('{{' . $clave . '}}');
}

function ip_usuario() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function generarNumeroSolicitud() {
    global $CONTENIDO;
    $prefijo = isset($CONTENIDO['NUMERO_SOLICITUD_PREFIJO']) ? $CONTENIDO['NUMERO_SOLICITUD_PREFIJO'] : 'SOL-';
    return $prefijo . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
}

function csrfToken() {
    if (session_id() === '') {
        @session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
    }
    return $_SESSION['csrf_token'];
}

function verificarCsrf($token) {
    if (session_id() === '') {
        @session_start();
    }
    return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token;
}

function requiereAdmin() {
    if (session_id() === '') {
        @session_start();
    }
    if (empty($_SESSION['admin_logado'])) {
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }
    // Validar tiempo de inactividad (SESSION_TTL)
    if (!empty($_SESSION['admin_ultimo_acceso'])) {
        $inactividad = time() - $_SESSION['admin_ultimo_acceso'];
        if ($inactividad > SESSION_TTL) {
            session_destroy();
            header('Location: ' . BASE_URL . 'admin/login.php?sesion_expirada=1');
            exit;
        }
    }
    $_SESSION['admin_ultimo_acceso'] = time();
}
?>