<?php
// Health check endpoint (solo para verificar que el entorno responde)
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status' => 'ok',
    'demo' => true,
    'message' => 'Sitio en modo demo estático para presentación'
]);
