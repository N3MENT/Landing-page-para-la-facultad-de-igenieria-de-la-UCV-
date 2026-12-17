<?php
/**
 * API Serverless: Login/Logout Panel Admin
 * POST /api/admin/login - Login
 * POST /api/admin/logout - Logout
 * GET  /api/admin/me - Verificar sesión
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'login';

if ($method === 'GET' && $action === 'me') {
    // Verificar sesión actual
    secure_session_start();
    if (!empty($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
        echo json_encode([
            'success' => true,
            'authenticated' => true,
            'user' => $_SESSION['admin_user'] ?? 'admin',
            'csrf_token' => csrf_token(),
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'authenticated' => false,
        ]);
    }
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

if ($action === 'logout') {
    admin_logout();
    echo json_encode(['success' => true, 'message' => 'Sesión cerrada.']);
    exit;
}

// Login
if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
    exit;
}

$usuario = trim($_POST['usuario'] ?? '');
$clave = $_POST['clave'] ?? '';

if ($usuario === '' || $clave === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Usuario y contraseña requeridos.']);
    exit;
}

if (admin_login($usuario, $clave)) {
    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso.',
        'user' => $usuario,
        'csrf_token' => csrf_token(),
    ]);
} else {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Credenciales inválidas.']);
}