<?php
require_once dirname(__FILE__) . '/../includes/auth.php';
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/rate_limit.php';

$error = '';
$ip = ip_usuario();

$user_value = '';

// Verificar rate limiting antes de procesar login
$locked_seconds = RateLimit::check($ip);
if ($locked_seconds > 0) {
    $error = 'Demasiados intentos fallidos. Intente de nuevo en ' . $locked_seconds . ' segundos.';
    security_log('Login bloqueado por rate limit desde IP: ' . $ip, 'WARNING');
} elseif (isset($_POST['ingresar'])) {
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $error = 'Solicitud inválida. Recargue la página e intente de nuevo.';
        security_log('Intento de login con CSRF token inválido', 'WARNING');
    } else {
        $user = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
        $pass = isset($_POST['clave']) ? (string)$_POST['clave'] : '';
        $user_value = $user;

        $user_ok = (bool)preg_match('/^[a-zA-Z0-9._-]{4,20}$/', $user);
        $pass_ok = (strlen($pass) >= 8 && strlen($pass) <= 64
            && preg_match('/[a-z]/', $pass)
            && preg_match('/[A-Z]/', $pass)
            && preg_match('/\d/', $pass)
            && preg_match('/[@#$%&*!?._-]/', $pass)
            && preg_match('/^[A-Za-z\d@#$%&*!?._-]{8,64}$/', $pass));

        if (!$user_ok || !$pass_ok) {
            // Mensaje genérico (no revela si el usuario existe)
            $error = 'Usuario o contraseña incorrectos.';
            RateLimit::hit($ip);
            security_log('Intento de login con formato inválido', 'WARNING');
        } else {
            // Comprobación segura de credenciales
            $auth_ok = false;
            if ($user === ADMIN_USER) {
                if (defined('ADMIN_PASS_HASH') && password_verify($pass, ADMIN_PASS_HASH)) {
                    $auth_ok = true;
                } elseif (defined('ADMIN_PASS') && $pass === ADMIN_PASS) {
                    $auth_ok = true;
                }
            }

            if ($auth_ok) {
                secure_session_start();
                session_regenerate_id(true);
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_logado'] = true; // compatibilidad
                $_SESSION['admin_user'] = $user;
                $_SESSION['admin_last_activity'] = time();
                $_SESSION['admin_last_regenerate'] = time();

                RateLimit::clear($ip);
                security_log('Login exitoso de administrador', 'INFO');
                header('Location: index.php');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos.';
                RateLimit::hit($ip);
                security_log('Intento de login fallido para usuario: [redactado]', 'WARNING');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Docente - <?php echo h(APP_NAME); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:var(--azul-profundo);color:#fff;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0;padding:20px;box-sizing:border-box;}
        .login-card{background:#fff;color:#0a1f33;padding:34px;border-radius:16px;width:100%;max-width:420px;box-shadow:0 16px 48px rgba(0,0,0,0.35);}
        .login-card h2{margin:0 0 24px 0;text-align:center;font-size:1.5rem;}
        .login-card label{display:block;margin:14px 0 6px;font-weight:bold;font-size:0.95rem;}
        .login-card input[type="text"],.login-card input[type="password"]{width:100%;padding:12px 14px;border:1px solid #ccc;border-radius:8px;box-sizing:border-box;font-size:1rem;color:#222;background:#fff;}
        .login-card input:focus{outline:none;border-color:var(--azul-claro);box-shadow:0 0 0 3px rgba(61,126,166,0.2);}
        .input-wrap{position:relative;}
        .input-wrap input{padding-right:44px;}
        .btn-toggle-pass{position:absolute;right:8px;top:50%;margin-top:-16px;width:32px;height:32px;border:none;background:transparent;color:#34495e;cursor:pointer;font-size:0.85rem;font-weight:700;padding:0;}
        .btn-toggle-pass:focus{outline:2px solid var(--azul-claro);outline-offset:2px;}
        .login-card button.btn-submit{width:100%;padding:12px;background:var(--azul-profundo);color:#fff;border:none;border-radius:8px;margin-top:20px;cursor:pointer;font-weight:700;font-size:1rem;}
        .login-card button.btn-submit:hover{background:var(--azul-claro);}
        .error{color:#b00;margin-top:12px;padding:10px;background:#ffe6e6;border-radius:6px;font-size:0.9rem;}
        .field-error{display:block;min-height:1.2em;margin-top:6px;color:#c0392b;font-size:0.82rem;line-height:1.3;}
        .input-invalid{border-color:#c0392b !important;background:#fff8f8 !important;}
        .help{margin-top:18px;font-size:0.8rem;color:#555;text-align:center;}
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Panel Docente</h2>
        <?php if ($error): ?><div class="error" id="server-error"><?php echo h($error); ?></div><?php endif; ?>
        <form method="post" action="login.php" id="loginForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">

            <label for="usuario">Usuario</label>
            <input type="text" name="usuario" id="usuario" required autofocus
                   autocomplete="username" minlength="4" maxlength="20"
                   pattern="^[a-zA-Z0-9._-]{4,20}$"
                   value="<?php echo h($user_value); ?>">
            <small class="field-error" id="usuario-error" aria-live="polite"></small>

            <label for="clave">Contraseña</label>
            <div class="input-wrap">
                <input type="password" name="clave" id="clave" required
                       autocomplete="current-password" minlength="8" maxlength="64">
                <button type="button" class="btn-toggle-pass" id="toggleClave" aria-label="Mostrar contraseña" aria-pressed="false">Ver</button>
            </div>
            <small class="field-error" id="clave-error" aria-live="polite"></small>

            <button type="submit" name="ingresar" class="btn-submit">Ingresar</button>
        </form>
        <div class="help">Acceso restringido para personal autorizado.</div>
    </div>

    <script>
    (function () {
        var usuario = document.getElementById('usuario');
        var clave = document.getElementById('clave');
        var usuarioError = document.getElementById('usuario-error');
        var claveError = document.getElementById('clave-error');
        var form = document.getElementById('loginForm');
        var toggle = document.getElementById('toggleClave');

        var userRegex = /^[a-zA-Z0-9._-]{4,20}$/;
        var passRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%&*!?._-])[A-Za-z\d@#$%&*!?._-]{8,64}$/;

        function setError(input, el, msg) {
            el.innerHTML = msg ? msg : '';
            if (msg) {
                input.className = input.className.replace(/\binput-invalid\b/g, '');
                input.className += ' input-invalid';
            } else {
                input.className = input.className.replace(/\s*\binput-invalid\b/g, '');
            }
        }

        function validarUsuario() {
            var v = usuario.value;
            if (!v) {
                setError(usuario, usuarioError, 'El usuario es obligatorio.');
                return false;
            }
            if (v.length < 4 || v.length > 20) {
                setError(usuario, usuarioError, 'El usuario debe tener entre 4 y 20 caracteres.');
                return false;
            }
            if (!userRegex.test(v)) {
                setError(usuario, usuarioError, 'Solo se permiten letras, números, punto (.), guion (-) y guion bajo (_), sin espacios.');
                return false;
            }
            setError(usuario, usuarioError, '');
            return true;
        }

        function validarClave() {
            var v = clave.value;
            if (!v) {
                setError(clave, claveError, 'La contraseña es obligatoria.');
                return false;
            }
            if (v.length < 8 || v.length > 64) {
                setError(clave, claveError, 'La contraseña debe tener entre 8 y 64 caracteres.');
                return false;
            }
            if (!/[a-z]/.test(v)) {
                setError(clave, claveError, 'Debe incluir al menos una letra minúscula.');
                return false;
            }
            if (!/[A-Z]/.test(v)) {
                setError(clave, claveError, 'Debe incluir al menos una letra mayúscula.');
                return false;
            }
            if (!/\d/.test(v)) {
                setError(clave, claveError, 'Debe incluir al menos un número.');
                return false;
            }
            if (!/[@#$%&*!?._-]/.test(v)) {
                setError(clave, claveError, 'Debe incluir al menos un carácter especial (@#$%&*!?._-).');
                return false;
            }
            if (!passRegex.test(v)) {
                setError(clave, claveError, 'La contraseña contiene caracteres no permitidos.');
                return false;
            }
            setError(clave, claveError, '');
            return true;
        }

        function onInput(fn) {
            return function () { fn(); };
        }

        if (usuario.addEventListener) {
            usuario.addEventListener('input', onInput(validarUsuario), false);
            usuario.addEventListener('blur', onInput(validarUsuario), false);
            clave.addEventListener('input', onInput(validarClave), false);
            clave.addEventListener('blur', onInput(validarClave), false);
        } else if (usuario.attachEvent) {
            usuario.attachEvent('onkeyup', onInput(validarUsuario));
            clave.attachEvent('onkeyup', onInput(validarClave));
        }

        if (toggle) {
            toggle.onclick = function () {
                var isHidden = clave.type === 'password';
                clave.type = isHidden ? 'text' : 'password';
                toggle.innerHTML = isHidden ? 'Ocultar' : 'Ver';
                toggle.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
                toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            };
        }

        if (form) {
            form.onsubmit = function (e) {
                var okUser = validarUsuario();
                var okPass = validarClave();
                if (!okUser || !okPass) {
                    if (e && e.preventDefault) e.preventDefault();
                    return false;
                }
                return true;
            };
        }
    })();
    </script>
</body>
</html>
