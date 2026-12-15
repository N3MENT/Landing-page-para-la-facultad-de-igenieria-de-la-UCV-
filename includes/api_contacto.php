<?php
/**
 * API JSON: Formulario de contacto público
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

$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$asunto = isset($_POST['asunto']) ? trim($_POST['asunto']) : '';
$mensaje = isset($_POST['mensaje']) ? trim($_POST['mensaje']) : '';

if ($nombre === '' || $email === '' || $mensaje === '') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos obligatorios.']);
    exit;
}

// Guardar mensaje de contacto en data/
$contacto = array(
    'nombre' => $nombre,
    'email' => $email,
    'asunto' => $asunto,
    'mensaje' => $mensaje,
    'fecha' => date('Y-m-d H:i:s'),
    'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''
);

// Usar Repository Factory para compatibilidad JSON/BD
$repo = RepositoryFactory::getRepository();
$repo->append('contactos', $contacto);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'message' => 'Mensaje enviado correctamente. Te contactaremos pronto.']);
exit;
?>