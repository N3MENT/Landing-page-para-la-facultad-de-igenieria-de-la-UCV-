<?php
/**
 * API JSON: Formulario de contacto público
 * Recibe datos por POST vía Fetch API y devuelve JSON.
 */
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/repository.php';
require_once dirname(__FILE__) . '/rate_limit.php';

// Solo aceptar peticiones AJAX
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

// Rate limiting por IP (10 envíos / 5 minutos)
$xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if ($xff !== '') {
    $partes = array_values(array_filter(array_map('trim', explode(',', $xff)), 'strlen'));
    if (count($partes) > 0) $ip = $partes[count($partes) - 1];
}
$rlKey = "api_contacto2_$ip";
if (RateLimit::check($rlKey, 10, 300) > 0) {
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}
RateLimit::hit($rlKey, 10, 300);

$lim = function ($v, $n) {
    $v = trim((string)$v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $n, 'UTF-8') : substr($v, 0, $n);
};

$nombre = isset($_POST['nombre']) ? $lim($_POST['nombre'], 120) : '';
$email = isset($_POST['email']) ? $lim($_POST['email'], 160) : '';
$asunto = isset($_POST['asunto']) ? $lim($_POST['asunto'], 200) : '';
$mensaje = isset($_POST['mensaje']) ? $lim($_POST['mensaje'], 2000) : '';

if ($nombre === '' || $email === '' || $mensaje === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos obligatorios.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Correo electrónico inválido.']);
    exit;
}

// Guardar mensaje de contacto
$contacto = array(
    'nombre' => $nombre,
    'email' => $email,
    'asunto' => $asunto,
    'mensaje' => $mensaje,
    'fecha' => date('Y-m-d H:i:s'),
    'ip' => $ip,
);

$repo = RepositoryFactory::getRepository();
$ok = $repo->append('contactos', $contacto);

header('Content-Type: application/json; charset=utf-8');
if ($ok) {
    echo json_encode(['success' => true, 'message' => 'Mensaje enviado correctamente. Te contactaremos pronto.'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar el mensaje. Intente de nuevo más tarde.']);
}
exit;
