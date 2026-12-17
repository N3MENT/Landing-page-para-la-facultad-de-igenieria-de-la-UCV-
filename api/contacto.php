<?php
/**
 * API Serverless: Formulario de contacto general
 * POST /api/contacto
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/rate_limit.php';

/**
 * IP real del cliente. En Vercel REMOTE_ADDR es el borde (compartido):
 * se usa la última IP del X-Forwarded-For (la que agrega el proxy, no
 * la que puede falsificar el cliente).
 */
function api_client_ip() {
    $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($xff !== '') {
        $partes = array_map('trim', explode(',', $xff));
        $partes = array_values(array_filter($partes, 'strlen'));
        if (count($partes) > 0) {
            return $partes[count($partes) - 1];
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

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

$ip = api_client_ip();
$rlKey = "api_contacto_$ip";
if (RateLimit::check($rlKey, 10, 300) > 0) {
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}
RateLimit::hit($rlKey, 10, 300);

function api_campo($clave, $limite = 500) {
    if (!isset($_POST[$clave])) return '';
    $valor = trim((string) $_POST[$clave]);
    return function_exists('mb_substr') ? mb_substr($valor, 0, $limite, 'UTF-8') : substr($valor, 0, $limite);
}

$nombre = api_campo('nombre', 120);
$email = api_campo('email', 160);
$asunto = api_campo('asunto', 200);
$mensaje = api_campo('mensaje', 2000);

if ($nombre === '' || $email === '' || $asunto === '' || $mensaje === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Correo electrónico inválido.']);
    exit;
}

$contacto = [
    'nombre' => $nombre,
    'email' => $email,
    'asunto' => $asunto,
    'mensaje' => $mensaje,
    'tipo' => 'contacto-general',
    'fecha' => date('Y-m-d H:i:s'),
    'ip' => $ip,
];

$repo = RepositoryFactory::getRepository();
$repo->append('contactos', $contacto);

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'message' => 'Mensaje enviado correctamente. Te responderemos pronto.'
]);
exit;