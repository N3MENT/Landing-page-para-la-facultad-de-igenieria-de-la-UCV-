<?php
/**
 * Vercel entrypoint/router (single Serverless Function).
 * Routes requests to the project's existing PHP pages/endpoints.
 * This keeps the Hobby plan under the 12-function limit.
 */

/** Página de error HTML institucional (sin dependencias). */
if (!function_exists('paginas_error_html')) {
    function paginas_error_html($codigo, $titulo, $mensaje) {
        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . (int)$codigo . ' - ' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>body{font-family:Arial,Helvetica,sans-serif;background:#0a1f33;color:#fff;'
            . 'display:flex;justify-content:center;align-items:center;height:100vh;margin:0;text-align:center;}'
            . '.card{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.2);'
            . 'padding:40px;border-radius:20px;max-width:420px;}h1{color:#ffb3b3;margin:0 0 14px;font-size:2.4rem;}'
            . 'h2{margin:0 0 10px;font-size:1.2rem;}p{color:#ccc;}</style></head><body><div class="card">'
            . '<h1>' . (int)$codigo . '</h1><h2>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><a href="/" style="color:#7ec8ff;">Volver al inicio</a></p></div></body></html>';
    }
}

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = $uri ?: '/';

// Normalize
if ($uri !== '/' ) {
    $uri = rtrim($uri, '/');
    if ($uri === '') $uri = '/';
}

// Map directories to index.php
if ($uri === '/' || $uri === '') {
    $target = '/index.php';
} elseif ($uri === '/admin') {
    $target = '/admin/index.php';
} elseif ($uri === '/api') {
    $target = '/api/health.php';
} elseif ($uri === '/la-escuela') {
    $target = '/la-escuela.php';
} elseif ($uri === '/departamentos') {
    $target = '/departamentos.php';
} elseif (preg_match('#^/departamentos/([a-z0-9-]+)$#i', $uri, $match)) {
    $target = '/departamento-detalle.php';
    $_GET['dep'] = strtolower($match[1]);
} else {
    $target = $uri;
}

// Block sensitive/internal files from direct web execution
$blockedExact = [
    '/config/config.php',
    '/.env',
    '/composer.json',
    '/composer.lock',
    '/vercel.json',
    '/.vercelignore',
    '/.htaccess',
    '/.user.ini',
];
$blockedPrefixes = [
    '/config/',
    '/scripts/',
    '/data/',
    '/database/',
];
// Archivos de diagnóstico/prueba: nunca deben exponerse en producción
$blockedFiles = [
    '/prueba_php.php',
    '/diagnostico_servidor.php',
    '/test_validar.php',
    '/server.log',
];
$blockedIncludes = (strpos($target, '/includes/') === 0 && !preg_match('#^/includes/api_[a-z0-9_]+\.php$#i', $target));

if (in_array($target, $blockedExact, true) || in_array($target, $blockedFiles, true) || $blockedIncludes) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    exit;
}
foreach ($blockedPrefixes as $p) {
    if (strpos($target, $p) === 0) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Forbidden';
        exit;
    }
}

// Resolve to file
$root = realpath(__DIR__ . '/..');
$candidate = realpath($root . $target);

// Prevent traversal and non-php static fallthrough
if ($candidate === false || strpos($candidate, $root) !== 0) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo paginas_error_html(404, 'Página no encontrada', 'La página que buscas no existe o fue movida.');
    exit;
}

// If it's this router itself, avoid loop
$self = realpath(__FILE__);
if ($candidate === $self) {
    // default to health or index
    $candidate = realpath($root . '/index.php');
}

if (!is_file($candidate)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo paginas_error_html(404, 'Página no encontrada', 'La página que buscas no existe o fue movida.');
    exit;
}

$ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
if ($ext !== 'php') {
    // Vercel sirve los archivos estáticos existentes antes de llegar aquí
    // (la ruta de extensiones de vercel.json). En local, `php -S` con este
    // router script también los resuelve al devolver false.
    if (is_file($candidate)) {
        return false;
    }
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo paginas_error_html(404, 'Página no encontrada', 'La página que buscas no existe o fue movida.');
    exit;
}

// Default HTML content type for pages; APIs override it with application/json.
$isApi = (strpos($target, '/api/') === 0 || strpos($target, '/includes/api_') === 0);
if (!$isApi) {
    header('Content-Type: text/html; charset=utf-8');
}

// Make relative includes and self-referencing forms resolve to the requested page.
$_SERVER['SCRIPT_NAME'] = $target;
$_SERVER['SCRIPT_FILENAME'] = $candidate;

// Adjust working dir and include
chdir(dirname($candidate));
require $candidate;
