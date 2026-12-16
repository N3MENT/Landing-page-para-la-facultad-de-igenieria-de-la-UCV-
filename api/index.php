<?php
/**
 * Vercel entrypoint/router (single Serverless Function).
 * Routes requests to the project's existing PHP pages/endpoints.
 * This keeps the Hobby plan under the 12-function limit.
 */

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
];
$blockedIncludes = (strpos($target, '/includes/') === 0 && !preg_match('#^/includes/api_[a-z0-9_]+\.php$#i', $target));

if (in_array($target, $blockedExact, true) || $blockedIncludes) {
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
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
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
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
if ($ext !== 'php') {
    // Static files should be served by Vercel filesystem; if we got here, 404.
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

// Adjust working dir and include
chdir(dirname($candidate));
require $candidate;
