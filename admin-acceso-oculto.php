<?php
/**
 * admin-acceso-oculto.php
 * Puerta oculta al panel docente.
 * Solo accesible desde la IP configurada en config/config.php (ADMIN_ALLOWED_IP).
 * Si no se define, se permite desde localhost para pruebas.
 */

require_once dirname(__FILE__) . '/includes/functions.php';

// IP permitida (configurar en config/config.php: define('ADMIN_ALLOWED_IP', '192.168.1.50');)
$ipPermitida = defined('ADMIN_ALLOWED_IP') ? ADMIN_ALLOWED_IP : '127.0.0.1';
$ipActual = ip_usuario();

if ($ipActual !== $ipPermitida && $ipActual !== '127.0.0.1' && $ipActual !== '::1') {
    header('HTTP/1.1 403 Forbidden');
    echo '<!DOCTYPE html>
    <html lang="es"><head><meta charset="UTF-8"><title>Acceso Restringido</title>
    <style>body{font-family:Arial;background:var(--azul-profundo,#0a1f33);color:#fff;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;text-align:center;}
    .card{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.2);padding:40px;border-radius:20px;backdrop-filter:blur(10px);}
    h1{color:#ffb3b3;margin-bottom:20px;}p{color:#ccc;}</style></head>
    <body>
    <div class="card">
        <h1>Acceso Restringido</h1>
        <p>Esta zona solo es accesible desde una IP autorizada.</p>
        <p>Tu IP: <?php echo h($ipActual); ?></p>
    </div>
    </body></html>';
    exit;
}

// Si ya está logueado, redirigir al panel
if (!empty($_SESSION['admin_logado'])) {
    header('Location: admin/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Acceso Docente - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            background: linear-gradient(135deg, var(--azul-profundo) 0%, var(--pizarra) 100%);
            color: #fff; display: flex; justify-content: center; align-items: center;
            min-height: 100vh; margin: 0;
        }
        .login-card {
            background: var(--vidrio-fondo);
            backdrop-filter: blur(20px);
            border: 1px solid var(--vidrio-borde);
            border-radius: 24px;
            padding: 40px;
            box-shadow: var(--vidrio-sombra);
            width: 100%; max-width: 400px;
        }
        .login-card h2 {
            margin-top: 0; text-align: center; color: #fff;
            font-family: Georgia, serif; font-size: 1.8rem; margin-bottom: 30px;
        }
        .login-card label {
            display: block; margin: 18px 0 8px; font-weight: 600;
            font-size: 0.9rem; color: rgba(255,255,255,0.9);
        }
        .login-card input[type="text"],
        .login-card input[type="password"] {
            width: 100%; padding: 12px 16px;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px; background: rgba(255,255,255,0.1);
            backdrop-filter: blur(5px); color: #fff; font-size: 1rem;
            box-sizing: border-box;
        }
        .login-card input[type="text"]:focus,
        .login-card input[type="password"]:focus {
            outline: none; border-color: var(--azul-claro);
            box-shadow: 0 0 0 3px rgba(61, 126, 166, 0.3);
        }
        .login-card button {
            width: 100%; padding: 14px; background: var(--azul-claro);
            color: #fff; border: none; border-radius: 50px;
            font-weight: 700; font-size: 1rem; cursor: pointer;
            margin-top: 25px; transition: all 0.3s ease;
        }
        .login-card button:hover {
            background: #fff; color: var(--azul-profundo);
            transform: translateY(-2px);
        }
        .error {
            background: rgba(255, 179, 179, 0.2);
            color: #ffb3b3; padding: 12px; border-radius: 10px;
            margin-top: 20px; font-size: 0.9rem;
            border: 1px solid rgba(255, 179, 179, 0.3);
        }
        .cred {
            margin-top: 25px; font-size: 0.8rem;
            color: rgba(255,255,255,0.5); text-align: center;
            border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Panel Docente</h2>
        <?php
        $error = '';
        if (isset($_POST['ingresar'])) {
            if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
                $error = 'Token de seguridad inválido.';
            } else {
                $user = isset($_POST['usuario']) ? $_POST['usuario'] : '';
                $pass = isset($_POST['clave']) ? $_POST['clave'] : '';
                if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
                    if (session_id() === '') { @session_start(); }
                    $_SESSION['admin_logado'] = true;
                    $_SESSION['admin_user'] = $user;
                    header('Location: admin/index.php');
                    exit;
                } else {
                    $error = 'Usuario o contraseña incorrectos.';
                }
            }
        }
        if ($error): ?><div class="error"><?php echo h($error); ?></div><?php endif; ?>
        <form method="post" action="admin-acceso-oculto.php">
            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
            <label>Usuario</label>
            <input type="text" name="usuario" required>
            <label>Contraseña</label>
            <input type="password" name="clave" required>
            <button type="submit" name="ingresar">Ingresar</button>
        </form>
        <div class="cred">
            Acceso restringido por IP.<br>
            Credenciales iniciales en config/config.php
        </div>
    </div>
</body>
</html>