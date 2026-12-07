<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
requiereAdmin();

$msg = '';
$configPath = dirname(__FILE__) . '/../config/config.php';
$configContent = file_get_contents($configPath);

if (isset($_POST['guardar_credenciales'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $nuevoUser = trim(isset($_POST['nuevo_usuario']) ? $_POST['nuevo_usuario'] : '');
        $nuevoPass = trim(isset($_POST['nueva_clave']) ? $_POST['nueva_clave'] : '');
        $confirmPass = trim(isset($_POST['confirmar_clave']) ? $_POST['confirmar_clave'] : '');

        if ($nuevoUser === '' || $nuevoPass === '') {
            $msg = 'Usuario y contraseña no pueden estar vacíos.';
        } elseif ($nuevoPass !== $confirmPass) {
            $msg = 'Las contraseñas no coinciden.';
        } else {
            // Reemplazar en config.php
            $configContent = preg_replace(
                "/define\('ADMIN_USER',\s*'[^']*'\);/",
                "define('ADMIN_USER', '" . addslashes($nuevoUser) . "');",
                $configContent
            );
            $configContent = preg_replace(
                "/define\('ADMIN_PASS',\s*'[^']*'\);/",
                "define('ADMIN_PASS', '" . addslashes($nuevoPass) . "');",
                $configContent
            );

            if (file_put_contents($configPath, $configContent) !== false) {
                $msg = 'Credenciales actualizadas correctamente. Use los nuevos datos en el próximo inicio de sesión.';
                // Destruir sesión actual para forzar re-login
                session_destroy();
                header('Location: login.php?credenciales_cambiadas=1');
                exit;
            } else {
                $msg = 'No se pudo escribir en config/config.php. Verifique permisos de escritura.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Cambiar Credenciales - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="credenciales.php" class="activo">Cambiar Clave/Usuario</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Cambiar Credenciales de Acceso</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>

            <?php if ($msg): ?>
                <div class="msg <?php echo strpos($msg, 'No se pudo') !== false ? 'msg-error' : ''; ?>">
                    <?php echo h($msg); ?>
                </div>
            <?php endif; ?>

            <form method="post" action="credenciales.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <div class="campo">
                    <label>Nuevo Usuario</label>
                    <input type="text" name="nuevo_usuario" required
                           value="<?php echo isset($_POST['nuevo_usuario']) ? h($_POST['nuevo_usuario']) : ''; ?>">
                </div>
                <div class="campo">
                    <label>Nueva Contraseña</label>
                    <input type="password" name="nueva_clave" required>
                </div>
                <div class="campo">
                    <label>Confirmar Contraseña</label>
                    <input type="password" name="confirmar_clave" required>
                </div>
                <div class="nota">
                    Las nuevas credenciales se guardarán en <code>config/config.php</code> y serán activas inmediatamente.
                </div>
                <button type="submit" name="guardar_credenciales" class="btn-guardar">Guardar Cambios</button>
            </form>
        </main>
    </div>
</body>
</html>