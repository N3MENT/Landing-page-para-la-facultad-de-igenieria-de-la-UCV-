<?php
// Health check endpoint (solo para verificar que el entorno responde)
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/supabase.php';

$persistencia = 'local-json';
if (Supabase::configured()) {
    $persistencia = 'supabase';
} elseif (defined('USE_DATABASE') && USE_DATABASE === true) {
    $persistencia = 'database';
}

echo json_encode(array(
    'status'      => 'ok',
    'app'         => defined('APP_NAME') ? APP_NAME : 'Facultad de Ingeniería UCV',
    'environment' => defined('APP_ENV') ? APP_ENV : 'production',
    'persistence' => $persistencia,
    'message'     => ($persistencia === 'supabase')
        ? 'Sitio conectado a Supabase'
        : 'Sitio en modo local/desarrollo',
), JSON_UNESCAPED_UNICODE);
