<?php
/**
 * API Serverless: Eliminar archivo de Vercel Blob
 * POST /api/admin/delete-file
 * Requiere autenticación admin
 * 
 * JSON Body: { "pathname": "centro-estudiantes/ce_20260101_abc123.jpg" }
 * o: { "url": "https://xxx.vercel-storage.com/centro-estudiantes/ce_20260101_abc123.jpg" }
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

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

// El CSRF puede llegar en $_POST (form) o en el cuerpo JSON (fetch)
$csrf = $_POST['csrf_token'] ?? ($input['csrf_token'] ?? '');
if (!$csrf || !csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
    exit;
}

$pathname = $input['pathname'] ?? '';
$url = $input['url'] ?? '';

if ($pathname === '' && $url === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Se requiere pathname o url.']);
    exit;
}

// Si solo viene URL, pasarla tal cual: Storage::deleteFile() sanea y
// extrae la ruta interna del bucket (Supabase / Blob) sin allowlist.
if ($pathname === '' && $url !== '') {
    $pathname = $url;
}

$result = Storage::deleteFile($pathname);

if ($result['success']) {
    echo json_encode(['success' => true, 'message' => 'Archivo eliminado.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $result['error'] ?? 'Error al eliminar.']);
}