<?php
/**
 * Establecer credenciales del panel admin en Supabase.
 *
 * Uso:
 *   php scripts/credenciales_nuevas.php <usuario> <password>
 *
 * Guardan en la clave 'credenciales' de config_textos (Supabase),
 * que tiene prioridad sobre ADMIN_USER/ADMIN_PASS_HASH de config.php.
 * Funciona igual en local y en producción (Vercel).
 */

require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/supabase.php';

if ($argc < 3) {
    fwrite(STDERR, "Uso: php scripts/credenciales_nuevas.php <usuario> <password>\n");
    exit(1);
}

$usuario = $argv[1];
$password = $argv[2];

// Validaciones idénticas a las del panel (admin/credenciales.php)
if (!preg_match('/^[a-zA-Z0-9._-]{4,20}$/', $usuario)) {
    fwrite(STDERR, "Usuario inválido: 4-20 caracteres, solo letras, números, punto, guion y guion bajo.\n");
    exit(1);
}
$pass_ok = strlen($password) >= 8 && strlen($password) <= 64
    && preg_match('/[a-z]/', $password)
    && preg_match('/[A-Z]/', $password)
    && preg_match('/\d/', $password)
    && preg_match('/[@#$%&*!?._-]/', $password)
    && preg_match('/^[A-Za-z\d@#$%&*!?._-]{8,64}$/', $password);
if (!$pass_ok) {
    fwrite(STDERR, "Contraseña inválida: 8-64 caracteres con minúscula, mayúscula, número y especial (@#\$%&*!?._-).\n");
    exit(1);
}

if (!Supabase::configured()) {
    fwrite(STDERR, "Supabase no configurado (revisa .env).\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);
if ($hash === false) {
    fwrite(STDERR, "No se pudo generar el hash.\n");
    exit(1);
}

$res = Supabase::rest('POST', 'config_textos', array(
    array('clave' => 'credenciales', 'valor' => array(
        'usuario' => $usuario,
        'pass_hash' => $hash,
        'actualizado_en' => date('c'),
    )),
), array('Prefer: resolution=merge-duplicates,return=minimal'));

if ($res['status'] < 200 || $res['status'] >= 300) {
    fwrite(STDERR, 'Error al guardar: ' . ($res['error'] ?? 'HTTP ' . $res['status']) . "\n");
    exit(1);
}

// Verificación leyendo de vuelta
$chk = Supabase::rest('GET', 'config_textos', null, array(), array(
    'clave' => 'eq.credenciales',
    'select' => 'valor',
));
$valor = (isset($chk['body'][0]['valor']) && is_array($chk['body'][0]['valor'])) ? $chk['body'][0]['valor'] : array();
$ok = isset($valor['pass_hash']) && password_verify($password, $valor['pass_hash']);

echo $ok
    ? "Credenciales establecidas y verificadas.\n  Usuario: $usuario\n  Password: $password\n"
    : "Se guardó pero la verificación falló. Revisa manualmente.\n";
exit($ok ? 0 : 1);
