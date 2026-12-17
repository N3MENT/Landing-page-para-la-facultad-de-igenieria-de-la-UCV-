<?php
/**
 * API Serverless: Canal de contacto y reportes del Centro de Estudiantes
 * POST /api/centro-estudiantes
 * 
 * Despliegue: Vercel Function (runtime php@8.3)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/rate_limit.php';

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

// Rate limiting por IP (IP real detrás del proxy de Vercel)
$xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if ($xff !== '') {
    $partes = array_values(array_filter(array_map('trim', explode(',', $xff)), 'strlen'));
    if (count($partes) > 0) $ip = $partes[count($partes) - 1];
}
$rlKey = "api_ce_$ip";
if (RateLimit::check($rlKey, 10, 300) > 0) { // 10 req / 5 min
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}
RateLimit::hit($rlKey, 10, 300);

function ce_campo($clave, $limite = 500) {
    if (!isset($_POST[$clave])) return '';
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

$contacto = [
    'nombre' => $nombre,
    'email' => $email,
    'asunto' => $motivo,
    'carrera' => $carrera,
    'mensaje' => $mensaje,
    'tipo' => 'centro-estudiantes',
    'fecha' => date('Y-m-d H:i:s'),
    'ip' => $ip,
];

// Usar Repository Factory para compatibilidad JSON/BD
$repo = RepositoryFactory::getRepository();
$repo->append('contactos', $contacto);

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'message' => 'Mensaje enviado correctamente. La junta directiva te responderá pronto.'
]);
exit;