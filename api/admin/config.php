<?php
/**
 * API Serverless: Gestión de configuración (Panel Admin)
 * GET/POST /api/admin/config
 * Requiere autenticación admin
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/functions.php';

requiereAdmin();

global $repository;

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Leer configuración
    $clave = $_GET['clave'] ?? '';
    if ($clave) {
        $data = $repository->read($clave);
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        // Listar todas las claves de configuración (funciona en Supabase,
        // BD relacional y JSON local sin depender de PDO directamente)
        try {
            if (method_exists($repository, 'listConfigKeys')) {
                $rows = $repository->listConfigKeys();
                echo json_encode(['success' => true, 'data' => $rows]);
            } else {
                echo json_encode(['success' => true, 'data' => []]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al listar la configuración.']);
        }
    }
    exit;
}

if ($method === 'POST') {
    // Guardar configuración
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
        exit;
    }
    
    $clave = $_POST['clave'] ?? '';
    $valor = $_POST['valor'] ?? '';
    
    if ($clave === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Clave requerida.']);
        exit;
    }
    
    // Decodificar JSON si viene como string
    $data = $valor;
    if (is_string($valor) && (str_starts_with($valor, '{') || str_starts_with($valor, '['))) {
        $decoded = json_decode($valor, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $data = $decoded;
        }
    }
    
    if ($repository->write($clave, $data)) {
        echo json_encode(['success' => true, 'message' => 'Configuración guardada.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al guardar.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método no permitido.']);