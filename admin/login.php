<?php
require_once dirname(__FILE__) . '/../includes/functions.php';

$error = '';
if (isset($_POST['ingresar'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $error = 'Token de seguridad inválido.';
    } else {
        $user = isset($_POST['usuario']) ? $_POST['usuario'] : '';
        $pass = isset($_POST['clave']) ? $_POST['clave'] : '';
        if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
            if (session_id() === '') {
                @session_start();
            }
            $_SESSION['admin_logado'] = true;
            $_SESSION['admin_user'] = $user;
            header('Location: index.php');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Acceso Docente - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:var(--azul-profundo);color:#fff;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}
        .login-card{background:#fff;color:#0a1f33;padding:34px;border-radius:16px;width:360px;box-shadow:0 16px 48px rgba(0,0,0,0.35);}
        .login-card h2{margin:0 0 24px 0;text-align:center;font-size:1.5rem;}
        .login-card label{display:block;margin:14px 0 6px;font-weight:bold;font-size:0.95rem;}
        .login-card input[type="text"],.login-card input[type="password"]{width:100%;padding:12px 14px;border:1px solid #ccc;border-radius:8px;box-sizing:border-box;font-size:1rem;color:#222;background:#fff;}
        .login-card input:focus{outline:none;border-color:var(--azul-claro);box-shadow:0 0 0 3px rgba(61,126,166,0.2);}
        .login-card button{width:100%;padding:12px;background:var(--azul-profundo);color:#fff;border:none;border-radius:8px;margin-top:20px;cursor:pointer;font-weight:700;font-size:1rem;}
        .login-card button:hover{background:var(--azul-claro);}
        .error{color:#b00;margin-top:12px;padding:10px;background:#ffe6e6;border-radius:6px;font-size:0.9rem;}
        .cred{margin-top:22px;font-size:12px;color:#555;border-top:1px solid #ddd;padding-top:14px;text-align:center;}
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Panel Docente</h2>
        <?php if ($error): ?><div class="error"><?php echo h($error); ?></div><?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
            <label>Usuario</label>
            <input type="text" name="usuario" required autofocus>
            <label>Contraseña</label>
            <input type="password" name="clave" required>
            <button type="submit" name="ingresar">Ingresar</button>
        </form>
        <div class="cred">
            Credenciales iniciales definidas en <code>config/config.php</code>.<br>
            Cambie ADMIN_USER y ADMIN_PASS en el primer uso.
        </div>
    </div>
</body>
</html>
