<?php
/**
 * API JSON: Canal de contacto y reportes del Centro de Estudiantes.
 * Recibe datos por POST vía Fetch API y devuelve JSON.
 */
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/repository.php';

// Solo aceptar peticiones AJAX
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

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
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos del formulario.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
    'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''
);

// Usar Repository Factory para compatibilidad JSON/BD
$repo = RepositoryFactory::getRepository();
$repo->append('contactos', $contacto);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'message' => 'Mensaje enviado correctamente. La junta directiva te responderá pronto.'
]);
exit;
