<?php
/**
 * API Serverless: Subida de archivos a Vercel Blob
 * POST /api/admin/upload
 * Requiere autenticación admin
 * 
 * FormData: file, subfolder (opcional, default: 'uploads')
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/storage.php';
require_once __DIR__ . '/../../includes/functions.php';

requiereAdmin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No se recibió archivo.']);
    exit;
}

$file = $_FILES['file'];
$subfolder = isset($_POST['subfolder']) ? trim($_POST['subfolder']) : 'uploads';

// Validar subfolder (solo alfanumérico, guiones, underscores)
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $subfolder)) {
    $subfolder = 'uploads';
}

$allowedTypes = [
    'image/jpeg', 'image/png', 'image/webp', 'image/gif',
    'application/pdf',
    'text/plain',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$maxSize = 10 * 1024 * 1024; // 10 MB

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'El archivo supera el límite del servidor.',
        UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite del formulario.',
        UPLOAD_ERR_PARTIAL => 'La subida fue parcial.',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta directorio temporal.',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir en disco.',
        UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión.',
    ];
    $msg = $errors[$file['error']] ?? 'Error desconocido en la subida.';
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

if (!in_array($file['type'], $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido.']);
    exit;
}

if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Archivo demasiado grande (máx 10 MB).']);
    exit;
}

// Verificar que es realmente una imagen si dice serlo
if (str_starts_with($file['type'], 'image/')) {
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El archivo no es una imagen válida.']);
        exit;
    }
}

// Subir usando Storage (Vercel Blob en producción, disco en local)
$result = Storage::uploadFile($subfolder, $file['tmp_name'], $file['name'], $file['type']);

if ($result['success']) {
    echo json_encode([
        'success' => true,
        'url' => $result['url'],
        'pathname' => $result['pathname'],
        'filename' => $result['filename'],
        'message' => 'Archivo subido correctamente.',
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $result['error'] ?? 'Error al subir archivo.']);
}