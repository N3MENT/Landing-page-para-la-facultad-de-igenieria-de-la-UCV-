<?php
/**
 * Diagnóstico de conexión con Supabase.
 *
 * Uso:
 *   php scripts/probar_supabase.php
 *
 * Verifica, en orden:
 *   1. Que SUPABASE_URL y SUPABASE_SERVICE_KEY existan (en .env o entorno)
 *   2. Que la URL responda y la clave sea válida
 *   3. Que las tablas config_textos y registros_app existan (SQL ejecutado)
 *   4. Que el bucket de storage exista
 */

require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/supabase.php';

function linea($simbolo, $texto) {
    echo "  $simbolo  $texto\n";
}

echo "\n=== Diagnostico de Supabase ===\n\n";

// 1. Configuracion presente
$url = Supabase::url();
$key = Supabase::key();
if ($url === '' || $key === '') {
    linea('X', 'SUPABASE_URL o SUPABASE_SECRET_KEY NO estan configuradas.');
    echo "\n  Agrega al archivo .env del proyecto:\n\n";
    echo "  SUPABASE_URL=https://TU-PROYECTO.supabase.co\n";
    echo "  SUPABASE_SECRET_KEY=sb_secret_... (clave privada)\n";
    echo "  SUPABASE_STORAGE_BUCKET=uploads\n";
    echo "\n  (Cuadro 'Connect to your project' en supabase.com)\n\n";
    exit(1);
}
linea('OK', 'Credenciales encontradas.');
linea('-', 'URL: ' . $url);
linea('-', 'Key: ' . substr($key, 0, 20) . '...(' . strlen($key) . ' chars)');

// 2. Probar autenticacion: contar filas de config_textos
$res = Supabase::rest('GET', 'config_textos', null, array(), array('select' => 'clave', 'limit' => '1'));
if ($res['status'] === 0) {
    linea('X', 'No se pudo conectar: ' . ($res['error'] ?? 'error de red/cURL'));
    exit(1);
}
if ($res['status'] === 401 || $res['status'] === 403) {
    linea('X', "Conexión rechazada (HTTP {$res['status']}): la clave es invalida o no es la service_role.");
    echo '   Detalle: ' . substr((string)($res['raw']), 0, 200) . "\n";
    exit(1);
}
if ($res['status'] === 404) {
    linea('X', 'La tabla config_textos NO existe. Ejecuta database/supabase_schema.sql en el SQL Editor.');
    exit(1);
}
if ($res['status'] >= 400) {
    linea('X', "Error HTTP {$res['status']}: " . substr((string)($res['error'] ?? $res['raw']), 0, 200));
    exit(1);
}
linea('OK', "Autenticacion valida y tabla config_textos existe (HTTP {$res['status']}).");

// 3. Contar contenido actual
$res2 = Supabase::rest('GET', 'config_textos', null, array(), array('select' => 'clave', 'order' => 'clave.asc'));
$totalCfg = is_array($res2['body']) ? count($res2['body']) : 0;
linea('OK', "Claves de configuracion guardadas: $totalCfg");
if ($totalCfg > 0 && is_array($res2['body'])) {
    $primeras = array_slice(array_column($res2['body'], 'clave'), 0, 8);
    linea('-', 'Ejemplos: ' . implode(', ', $primeras) . ($totalCfg > 8 ? ' ...' : ''));
}

$res3 = Supabase::rest('GET', 'registros_app', null, array(), array('select' => 'id,clave', 'limit' => '1000'));
$totalReg = is_array($res3['body']) ? count($res3['body']) : 0;
if ($res3['status'] === 200) {
    linea('OK', "Registros en registros_app: $totalReg");
    if ($totalReg > 0 && is_array($res3['body'])) {
        $porClave = array();
        foreach ($res3['body'] as $r) {
            $c = $r['clave'] ?? '?';
            $porClave[$c] = ($porClave[$c] ?? 0) + 1;
        }
        ksort($porClave);
        foreach ($porClave as $c => $n) {
            linea('-', "  $c: $n");
        }
    }
} else {
    linea('X', "registros_app no accesible: HTTP {$res3['status']} — ejecuta database/supabase_schema.sql");
}

// 4. Bucket de storage
$bucket = Supabase::bucket();
$bucketOk = false;
// Método 1: obtener el bucket por ID
$res4 = Supabase::request('GET', '/storage/v1/bucket/' . rawurlencode($bucket));
if ($res4['status'] === 200) {
    $bucketOk = true;
} else {
    // Método 2: listar todos los buckets
    $res4b = Supabase::request('GET', '/storage/v1/bucket');
    if ($res4b['status'] === 200 && is_array($res4b['body'])) {
        foreach ($res4b['body'] as $b) {
            if (($b['name'] ?? '') === $bucket) { $bucketOk = true; break; }
        }
    } elseif ($res4b['status'] === 400) {
        $probe = Supabase::request('GET', '/storage/v1/object/list/' . rawurlencode($bucket));
        $bucketOk = ($probe['status'] === 200);
    }
}
if ($bucketOk) {
    linea('OK', "Bucket de storage '$bucket' existe.");
} else {
    linea('!', "Bucket '$bucket' no encontrado. Crealo en Supabase: Storage -> New bucket (nombre '$bucket', PUBLICO).");
}

echo "\n=== Resultado: " . ($res2['status'] === 200 ? "SUPABASE CONECTADO CORRECTAMENTE" : "REVISAR ERRORES ARRIBA") . " ===\n\n";
exit($res2['status'] === 200 ? 0 : 1);
