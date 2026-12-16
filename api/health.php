<?php
/**
 * Health Check Endpoint
 * GET /api/health
 * Para monitoreo y verificación de despliegue
 */
header('Content-Type: application/json; charset=utf-8');

$checks = [
    'php_version' => PHP_VERSION,
    'timestamp' => date('c'),
    'environment' => $_ENV['APP_ENV'] ?? 'unknown',
];

// Verificar DB si está configurada
if (defined('USE_DATABASE') && USE_DATABASE === true) {
    try {
        require_once __DIR__ . '/../includes/repository.php';
        $repo = RepositoryFactory::getRepository();
        if ($repo instanceof DbRepository) {
            $pdo = $repo->getConnection();
            if ($pdo) {
                $stmt = $pdo->query('SELECT 1');
                $checks['database'] = $stmt ? 'connected' : 'error';
            } else {
                $checks['database'] = 'connection_failed';
            }
        } else {
            $checks['database'] = 'not_using_db';
        }
    } catch (Exception $e) {
        $checks['database'] = 'error: ' . $e->getMessage();
    }
} else {
    $checks['database'] = 'disabled (JSON mode)';
}

// Verificar extensiones requeridas
$requiredExts = ['pdo', 'pdo_pgsql', 'json', 'mbstring', 'gd', 'fileinfo', 'curl'];
$missing = [];
foreach ($requiredExts as $ext) {
    if (!extension_loaded($ext)) $missing[] = $ext;
}
$checks['extensions'] = empty($missing) ? 'all_loaded' : 'missing: ' . implode(', ', $missing);

// Vercel Blob
$checks['blob_configured'] = (defined('BLOB_READ_WRITE_TOKEN') || !empty($_ENV['BLOB_READ_WRITE_TOKEN'])) ? true : false;

http_response_code(empty($missing) ? 200 : 503);
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);