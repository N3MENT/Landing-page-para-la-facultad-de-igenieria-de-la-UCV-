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

if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$pathname = $input['pathname'] ?? '';
$url = $input['url'] ?? '';

if ($pathname === '' && $url === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Se requiere pathname o url.']);
    exit;
}

// Si viene URL, extraer pathname
if ($url !== '') {
    $parsed = parse_url($url);
    $pathname = ltrim($parsed['path'], '/');
}

$result = Storage::deleteFile($pathname);

if ($result['success']) {
    echo json_encode(['success' => true, 'message' => 'Archivo eliminado.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $result['error'] ?? 'Error al eliminar.']);
}