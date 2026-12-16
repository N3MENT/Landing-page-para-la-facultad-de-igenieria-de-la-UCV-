<?php
/**
 * Script de migración de base de datos para Neon Postgres
 * Ejecutar: php scripts/migrate.php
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

echo "Conectando a: {$host}:{$port}/{$dbname}...\n";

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

$sqlFile = __DIR__ . '/schema.sql';
if (!file_exists($sqlFile)) {
    echo "✗ No se encuentra schema.sql\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);
$statements = array_filter(array_map('trim', explode(';', $sql)));

echo "Ejecutando " . count($statements) . " sentencias...\n";

$success = 0;
$errors = 0;

foreach ($statements as $stmt) {
    if ($stmt === '' || str_starts_with($stmt, '--')) continue;
    
    try {
        $pdo->exec($stmt);
        $success++;
    } catch (PDOException $e) {
        // Ignorar errores de "ya existe" para índices/constraints
        $msg = $e->getMessage();
        if (stripos($msg, 'already exists') !== false || stripos($msg, 'duplicate') !== false) {
            $success++;
        } else {
            echo "✗ Error: $msg\n";
            echo "   En: " . substr($stmt, 0, 100) . "...\n";
            $errors++;
        }
    }
}

echo "\n=== RESULTADO ===\n";
echo "Exitosas: $success\n";
echo "Errores:  $errors\n";

if ($errors === 0) {
    echo "\n✓ Migración completada correctamente\n";
} else {
    echo "\n⚠ Migración completada con advertencias\n";
}