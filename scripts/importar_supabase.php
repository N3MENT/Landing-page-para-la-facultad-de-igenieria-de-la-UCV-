<?php
/**
 * Importar el contenido local (data/*.json) a Supabase.
 *
 * Uso (una sola vez, ANTES del primer deploy con Supabase):
 *   php scripts/importar_supabase.php
 *
 * Requiere que .env tenga SUPABASE_URL y SUPABASE_SERVICE_KEY.
 * Sube cada archivo data/<clave>.json como clave de configuración
 * (config_textos) o como lista de registros (registros_app),
 * según la clave.
 */

require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/supabase.php';

if (!Supabase::configured()) {
    fwrite(STDERR, "ERROR: define SUPABASE_URL y SUPABASE_SERVICE_KEY en .env primero.\n");
    exit(1);
}

// Claves que el sitio trata como LISTAS de registros (append)
$listas = array(
    'contactos', 'inscripciones', 'precios', 'horarios', 'eventos',
    'config_galeria', 'galeria', 'libros', 'rate_limit', 'security_logs',
    'config_carreras', 'config_trimestres',
);

// Claves que son configuración única (write/upsert) - todo lo demás
$archivos = glob(DATA_DIR . '*.json');
if (!is_array($archivos) || count($archivos) === 0) {
    echo "No hay archivos JSON en " . DATA_DIR . " para importar.\n";
    exit(0);
}

$ok = 0; $fail = 0;
foreach ($archivos as $archivo) {
    $clave = basename($archivo, '.json');
    // No importar sesiones ni logs
    if (strpos($clave, 'session_') === 0 || $clave === 'security_logs' || $clave === 'rate_limit') {
        echo "  - omitido: $clave (efímero)\n";
        continue;
    }
    $contenido = @file_get_contents($archivo);
    $datos = $contenido !== false ? json_decode($contenido, true) : null;
    if (!is_array($datos)) {
        echo "  - omitido: $clave (JSON inválido o vacío)\n";
        continue;
    }

    $esLista = in_array($clave, $listas, true) && array_values($datos) === $datos;

    if ($esLista) {
        // Lista de registros -> una fila por elemento
        $filas = array();
        foreach ($datos as $registro) {
            $filas[] = array('clave' => $clave, 'datos_json' => $registro);
        }
        if (count($filas) === 0) { echo "  - vacío: $clave\n"; continue; }
        $res = Supabase::rest('POST', 'registros_app', $filas, array('Prefer: return=minimal'));
    } else {
        // Clave de configuración -> upsert en config_textos
        $res = Supabase::rest('POST', 'config_textos', array(
            array('clave' => $clave, 'valor' => $datos),
        ), array('Prefer: resolution=merge-duplicates,return=minimal'));
    }

    if ($res['status'] >= 200 && $res['status'] < 300) {
        echo "  ✓ $clave (" . ($esLista ? count($filas) . ' registros' : 'configuración') . ")\n";
        $ok++;
    } else {
        echo "  ✗ $clave — " . ($res['error'] ?? 'HTTP ' . $res['status']) . "\n";
        $fail++;
    }
}

echo "\nListo. Importadas: $ok | Fallidas: $fail\n";
if ($fail > 0) {
    echo "Revisa que ejecutaste database/supabase_schema.sql en Supabase.\n";
    exit(1);
}
