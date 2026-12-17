<?php
/**
 * API JSON: Canal de contacto y reportes del Centro de Estudiantes.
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
$rlKey = "api_ce2_$ip";
if (RateLimit::check($rlKey, 10, 300) > 0) {
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}
RateLimit::hit($rlKey, 10, 300);

function ce_campo($clave, $limite = 500) {
    if (!isset($_POST[$clave])) {
        return '';
    }
    $valor = trim((string) $_POST[$clave]);
    if (function_exists('mb_substr')) {
        return mb_substr($valor, 0, $limite, 'UTF-8');
    }
    return substr($valor, 0, $limite);
}

$nombre = ce_campo('nombre', 120);
$email = ce_campo('email', 160);
$carrera = ce_campo('carrera', 120);
$motivo = ce_campo('motivo', 80);
$mensaje = ce_campo('mensaje', 2000);

if ($nombre === '' || $email === '' || $carrera === '' || $motivo === '' || $mensaje === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos del formulario.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Ingresa un correo electrónico válido.']);
    exit;
}

$contacto = array(
    'nombre' => $nombre,
    'email' => $email,
    'asunto' => $motivo,
    'carrera' => $carrera,
    'mensaje' => $mensaje,
    'tipo' => 'centro-estudiantes',
    'fecha' => date('Y-m-d H:i:s'),
    'ip' => $ip
);

// Usar Repository Factory para compatibilidad JSON/BD
$repo = RepositoryFactory::getRepository();
$ok = $repo->append('contactos', $contacto);

header('Content-Type: application/json; charset=utf-8');
if ($ok) {
    echo json_encode([
        'success' => true,
        'message' => 'Mensaje enviado correctamente. La junta directiva te responderá pronto.'
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar el mensaje. Intente de nuevo más tarde.']);
}
exit;
