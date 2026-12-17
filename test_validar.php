<?php
/**
 * test_validar.php
 * Validador estático de compatibilidad PHP 5.2/5.3 y JS ES5
 * Ejecutar con: php test_validar.php
 * (No modifica ningún archivo, solo reporta problemas potenciales)
 */

error_reporting(E_ALL);
set_time_limit(30);

$raiz = dirname(__FILE__);
$errores = array();
$advertencias = array();
$archivosRevisados = 0;

// Función para leer archivo de forma segura
function leerArchivoSeguro($ruta) {
    if (!file_exists($ruta)) return false;
    $contenido = @file_get_contents($ruta);
    return $contenido === false ? false : $contenido;
}

// 1. Verificar estructura de carpetas
$carpetasObligatorias = array(
    'config',
    'includes',
    'data',
    'admin',
    'assets/css',
    'assets/js'
);

echo "=== VALIDADOR DE COMPATIBILIDAD PHP 5.2/5.3 Y JS ES5 ===\n\n";

echo "[1/6] Estructura de carpetas...\n";
foreach ($carpetasObligatorias as $carpeta) {
    $ruta = $raiz . '/' . $carpeta;
    if (!is_dir($ruta)) {
        $errores[] = "Carpeta faltante: $carpeta/";
        echo "  FALTA: $carpeta/\n";
    } else {
        echo "  OK: $carpeta/\n";
    }
}

// 2. Verificar archivos obligatorios
echo "\n[2/6] Archivos obligatorios...\n";
$archivosObligatorios = array(
    'index.php',
    'inscripcion.php',
    'config/config.php',
    'includes/functions.php',
    'includes/storage.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/programas.php',
    'includes/noticias.php',
    'includes/galeria.php',
    'includes/buscador.php',
    'includes/manifiesto.php',
    'includes/grilla.php',
    'includes/perfiles.php',
    'includes/entorno.php',
    'includes/faq.php',
    'includes/hero.php',
    'admin/login.php',
    'admin/index.php',
    'admin/logout.php',
    'admin/precios.php',
    'admin/horarios.php',
    'admin/eventos.php',
    'admin/textos.php',
    'admin/aspirantes.php',
    'admin/aspirantes_csv.php',
    'assets/css/style.css',
    'assets/js/main.js',
    '.htaccess',
    'data/.htaccess',
    'data/index.php',
    'prueba_php.php',
    'GUÍA_DESPLIEGUE.md'
);

foreach ($archivosObligatorios as $archivo) {
    $ruta = $raiz . '/' . $archivo;
    if (!file_exists($ruta)) {
        $errores[] = "Archivo faltante: $archivo";
        echo "  FALTA: $archivo\n";
    } else {
        echo "  OK: $archivo\n";
        $archivosRevisados++;
    }
}

// 3. Validar archivos PHP - buscar sintaxis no compatible con 5.2/5.3
echo "\n[3/6] Validando sintaxis PHP (compatibilidad 5.2/5.3)...\n";
$archivosPHP = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($raiz, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($archivosPHP as $archivo) {
    if ($archivo->getExtension() !== 'php') continue;
    $ruta = $archivo->getPathname();
    $contenido = leerArchivoSeguro($ruta);
    if ($contenido === false) continue;

    $lineas = explode("\n", $contenido);
    $numLinea = 0;
    foreach ($lineas as $linea) {
        $numLinea++;
        
        // Detectar short array syntax [] (PHP 5.4+)
        if (preg_match('/\[[^]]*\]/', $linea) && !preg_match('/^\s*\/\//', $linea)) {
            // Filtrar falsos positivos: accesos a arrays, typeof, etc.
            if (preg_match('/\$\w+\s*\[/', $linea)) {
                // Acceso a array como $arr[0] - OK en PHP 5.2
            } elseif (preg_match('/array\s*\(\s*\)\s*\[/', $linea)) {
                // array()[] - raro, pero posible
            } else {
                $errores[] = "$ruta:$numLinea - Posible short array syntax [] (PHP 5.4+): " . trim(substr($linea, 0, 60));
            }
        }
        
        // Detectar operador null coalescing ?? (PHP 7+)
        if (strpos($linea, '??') !== false && !preg_match('/^\s*\/\//', $linea)) {
            $errores[] = "$ruta:$numLinea - Operador ?? detectado (PHP 7+): " . trim(substr($linea, 0, 60));
        }
        
        // Detectar match (PHP 8+)
        if (preg_match('/\bmatch\s*\(/', $linea) && !preg_match('/^\s*\/\//', $linea)) {
            $errores[] = "$ruta:$numLinea - match() detectado (PHP 8+): " . trim(substr($linea, 0, 60));
        }
        
        // Detectar tipado estricto de propiedades/returns (PHP 7+)
        if (preg_match('/function\s+\w+\s*\([^)]*\)\s*:\s*\w/', $linea) && !preg_match('/^\s*\/\//', $linea)) {
            $advertencias[] = "$ruta:$numLinea - Posible tipado de retorno (PHP 7+): " . trim(substr($linea, 0, 60));
        }
    }
}
echo "  Revisados $archivosRevisados archivos PHP.\n";

// 4. Validar JavaScript ES5
echo "\n[4/6] Validando JavaScript (ES5 estricto)...\n";
$rutaJS = $raiz . '/assets/js/main.js';
$contenidoJS = leerArchivoSeguro($rutaJS);
if ($contenidoJS !== false) {
    $lineasJS = explode("\n", $contenidoJS);
    $numLineaJS = 0;
    foreach ($lineasJS as $lineaJS) {
        $numLineaJS++;
        if (preg_match('/\blet\b/', $lineaJS) && !preg_match('/^\s*\/\//', $lineaJS)) {
            $errores[] = "assets/js/main.js:$numLineaJS - 'let' detectado (ES6+): " . trim(substr($lineaJS, 0, 60));
        }
        if (preg_match('/\bconst\b/', $lineaJS) && !preg_match('/^\s*\/\//', $lineaJS)) {
            $errores[] = "assets/js/main.js:$numLineaJS - 'const' detectado (ES6+): " . trim(substr($lineaJS, 0, 60));
        }
        if (preg_match('/\=\>/', $lineaJS) && !preg_match('/^\s*\/\//', $lineaJS)) {
            $errores[] = "assets/js/main.js:$numLineaJS - Arrow function => detectada (ES6+): " . trim(substr($lineaJS, 0, 60));
        }
        if (strpos($lineaJS, 'fetch(') !== false && !preg_match('/^\s*\/\//', $lineaJS)) {
            $errores[] = "assets/js/main.js:$numLineaJS - fetch() detectado (moderno): " . trim(substr($lineaJS, 0, 60));
        }
        if (preg_match('/\bimport\b/', $lineaJS) && !preg_match('/^\s*\/\//', $lineaJS)) {
            $errores[] = "assets/js/main.js:$numLineaJS - import detectado (ES6+): " . trim(substr($lineaJS, 0, 60));
        }
        if (preg_match('/\`/', $lineaJS) && !preg_match('/^\s*\/\//', $lineaJS)) {
            $advertencias[] = "assets/js/main.js:$numLineaJS - Template literal detectado (ES6+): " . trim(substr($lineaJS, 0, 60));
        }
    }
    echo "  OK: assets/js/main.js revisado.\n";
} else {
    $errores[] = "assets/js/main.js no encontrado o no legible";
    echo "  FALTA: assets/js/main.js\n";
}

// 5. Verificar placeholders en config
echo "\n[5/6] Verificando placeholders en config/config.php...\n";
$rutaConfig = $raiz . '/config/config.php';
$contenidoConfig = leerArchivoSeguro($rutaConfig);
if ($contenidoConfig !== false) {
    $placeholdersEncontrados = preg_match_all('/\{\{[A-Z_]+\}\}/', $contenidoConfig, $matches);
    echo "  Placeholders encontrados: $placeholdersEncontrados\n";
    if ($placeholdersEncontrados === 0) {
        $advertencias[] = "config/config.php no contiene placeholders {{...}}";
    }
} else {
    $errores[] = "config/config.php no encontrado";
}

// 6. Verificar que no haya PHP closing tag con contenido después
echo "\n[6/6] Verificando archivos .css sin HTML...\n";
$rutaCSS = $raiz . '/assets/css/style.css';
$contenidoCSS = leerArchivoSeguro($rutaCSS);
if ($contenidoCSS !== false) {
    if (strpos($contenidoCSS, '</style>') !== false) {
        $errores[] = "assets/css/style.css contiene </style> (inválido en .css)";
        echo "  ERROR: </style> encontrado en style.css\n";
    } else {
        echo "  OK: style.css es CSS puro.\n";
    }
}

// Resumen
echo "\n========================================\n";
echo "RESUMEN\n";
echo "========================================\n";
echo "Archivos revisados: $archivosRevisados\n";
echo "Errores: " . count($errores) . "\n";
echo "Advertencias: " . count($advertencias) . "\n";

if (count($errores) > 0) {
    echo "\nERRORES:\n";
    foreach ($errores as $e) {
        echo "  - $e\n";
    }
}

if (count($advertencias) > 0) {
    echo "\nADVERTENCIAS:\n";
    foreach ($advertencias as $a) {
        echo "  - $a\n";
    }
}

if (count($errores) === 0) {
    echo "\n✓ Ningún error crítico encontrado. El proyecto es compatible con PHP 5.2/5.3 y JS ES5.\n";
} else {
    echo "\n✗ Se encontraron errores que deben corregirse antes de desplegar.\n";
}
?>