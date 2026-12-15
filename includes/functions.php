<?php
// Funciones auxiliares - PHP 5.2/5.3 compatible

require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/auth.php';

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

/**
 * Alias de compatibilidad para código existente
 * Usa las nuevas funciones seguras de auth.php
 */
function csrfToken() {
    return csrf_token();
}

function verificarCsrf($token) {
    return csrf_verify($token);
}

/**
 * Alias de compatibilidad - redirige al nuevo require_admin() de auth.php
 */
function requiereAdmin() {
    require_admin();
}
?>