<?php
/**
 * Script de datos iniciales (seed) para Neon Postgres
 * Ejecutar: php scripts/seed.php
 */
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? 5432;
$dbname = $_ENV['DB_NAME'] ?? 'neondb';
$user = $_ENV['DB_USER'] ?? 'postgres';
$pass = $_ENV['DB_PASS'] ?? '';
$sslmode = $_ENV['DB_SSL_MODE'] ?? 'require';

$dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "✓ Conexión exitosa\n";
} catch (PDOException $e) {
    echo "✗ Error de conexión: " . $e->getMessage() . "\n";
    exit(1);
}

// Cargar config.php para obtener defaults
require_once __DIR__ . '/../config/config.php';

echo "Insertando datos iniciales...\n";

// 1. Insertar config_textos desde $CONTENIDO
$stmt = $pdo->prepare("
    INSERT INTO config_textos (clave, valor, actualizado_en)
    VALUES (:clave, :valor::jsonb, NOW())
    ON CONFLICT (clave) DO UPDATE SET
        valor = EXCLUDED.valor,
        actualizado_en = NOW()
");

$count = 0;
foreach ($CONTENIDO as $clave => $valor) {
    // Saltar placeholders vacíos {{...}}
    if (is_string($valor) && strpos($valor, '{{') === 0) continue;
    if ($valor === '') continue;
    
    $json = is_array($valor) ? json_encode($valor, JSON_UNESCAPED_UNICODE) : json_encode($valor, JSON_UNESCAPED_UNICODE);
    
    try {
        $stmt->execute([':clave' => $clave, ':valor' => $json]);
        $count++;
    } catch (PDOException $e) {
        echo "  ✗ Error en $clave: " . $e->getMessage() . "\n";
    }
}
echo "  config_textos: $count claves insertadas/actualizadas\n";

// 2. Carreras
$stmt = $pdo->prepare("
    INSERT INTO config_carreras (nombre, activa, orden)
    VALUES (:nombre, true, :orden)
    ON CONFLICT (nombre) DO NOTHING
");

foreach ($CARRERAS as $i => $carrera) {
    if (strpos($carrera, '{{') === 0) continue;
    $stmt->execute([':nombre' => $carrera, ':orden' => $i + 1]);
}
echo "  config_carreras: " . count($CARRERAS) . " procesadas\n";

// 3. Trimestres
$stmt = $pdo->prepare("
    INSERT INTO config_trimestres (nombre, activo, orden)
    VALUES (:nombre, true, :orden)
    ON CONFLICT (nombre) DO NOTHING
");

foreach ($TRIMESTRES as $i => $trimestre) {
    if (strpos($trimestre, '{{') === 0) continue;
    $stmt->execute([':nombre' => $trimestre, ':orden' => $i + 1]);
}
echo "  config_trimestres: " . count($TRIMESTRES) . " procesados\n";

// 4. Departamentos (defaults para landing)
$departamentosDefaults = [
    ['Ingeniería Civil', 1],
    ['Ingeniería Mecánica', 2],
    ['Ingeniería Eléctrica', 3],
    ['Ingeniería Química', 4],
    ['Ingeniería Industrial', 5],
    ['Ingeniería de Sistemas', 6],
];

$stmt = $pdo->prepare("
    INSERT INTO departamentos (nombre, orden, activo)
    VALUES (:nombre, :orden, true)
    ON CONFLICT DO NOTHING
");

foreach ($departamentosDefaults as $d) {
    $stmt->execute([':nombre' => $d[0], ':orden' => $d[1]]);
}
echo "  departamentos: " . count($departamentosDefaults) . " insertados\n";

echo "\n✓ Seed completado\n";