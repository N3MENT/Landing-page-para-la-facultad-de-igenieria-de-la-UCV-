<?php
/**
 * admin-acceso-oculto.php
 * Puerta oculta al panel docente.
 * Solo accesible desde la IP configurada en config/config.php (ADMIN_ALLOWED_IP).
 */

require_once dirname(__FILE__) . '/includes/functions.php';
require_once dirname(__FILE__) . '/includes/auth.php';
require_once dirname(__FILE__) . '/includes/rate_limit.php';

// IP permitida (configurar en config/config.php: define('ADMIN_ALLOWED_IP', '...');)
$ipPermitida = defined('ADMIN_ALLOWED_IP') ? ADMIN_ALLOWED_IP : '127.0.0.1';
$ipActual = ip_usuario();

if ($ipActual !== $ipPermitida && $ipActual !== '127.0.0.1' && $ipActual !== '::1') {
    header('HTTP/1.1 403 Forbidden');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso Restringido</title>
    <style>body{font-family:Arial;background:#0a1f33;color:#fff;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;text-align:center;}
    .card{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.2);padding:40px;border-radius:20px;}
    h1{color:#ffb3b3;margin-bottom:20px;}p{color:#ccc;}</style></head>
    <body><div class="card"><h1>Acceso Restringido</h1><p>Esta zona solo es accesible desde una IP autorizada.</p></div></body></html>';
    exit;
}

// Si ya está logueado, redirigir al panel
secure_session_start();
if (!empty($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    header('Location: admin/index.php');
    exit;
}

$error = '';
$user_value = '';

// Verificar rate limiting antes de procesar login
$locked_seconds = RateLimit::check($ipActual);
if ($locked_seconds > 0) {
    $error = 'Demasiados intentos fallidos. Intente de nuevo en ' . $locked_seconds . ' segundos.';
    security_log('Login oculto bloqueado por rate limit desde IP: ' . $ipActual, 'WARNING');
} elseif (isset($_POST['ingresar'])) {
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $error = 'Solicitud inválida. Recargue la página e intente de nuevo.';
        security_log('Intento de login oculto con CSRF token inválido', 'WARNING');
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
            $error = 'Usuario o contraseña incorrectos.';
            RateLimit::hit($ipActual);
            security_log('Intento de login oculto con formato inválido', 'WARNING');
        } else {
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

                RateLimit::clear($ipActual);
                security_log('Login exitoso via acceso oculto', 'INFO');
                header('Location: admin/index.php');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos.';
                RateLimit::hit($ipActual);
                security_log('Intento de login fallido via acceso oculto para usuario: [redactado]', 'WARNING');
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
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Segoe UI', Arial, Helvetica, sans-serif; background: linear-gradient(135deg, var(--azul-profundo) 0%, var(--pizarra) 100%); color: #fff; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding:20px; box-sizing:border-box; }
        .login-card { background: var(--vidrio-fondo); backdrop-filter: blur(20px); border: 1px solid var(--vidrio-borde); border-radius: 24px; padding: 40px; box-shadow: var(--vidrio-sombra); width: 100%; max-width: 420px; }
        .login-card h2 { margin-top: 0; text-align: center; color: #fff; font-family: Georgia, serif; font-size: 1.8rem; margin-bottom: 30px; }
        .login-card label { display: block; margin: 18px 0 8px; font-weight: 600; font-size: 0.9rem; color: rgba(255,255,255,0.9); }
        .login-card input[type="text"], .login-card input[type="password"] { width: 100%; padding: 12px 16px; border: 1px solid rgba(255,255,255,0.2); border-radius: 10px; background: rgba(255,255,255,0.1); color: #fff; font-size: 1rem; box-sizing: border-box; }
        .login-card input:focus { outline: none; border-color: var(--azul-claro); box-shadow: 0 0 0 3px rgba(61, 126, 166, 0.3); }
        .input-wrap{position:relative;}
        .input-wrap input{padding-right:52px;}
        .btn-toggle-pass{position:absolute;right:10px;top:50%;margin-top:-14px;border:none;background:transparent;color:#fff;cursor:pointer;font-size:0.8rem;font-weight:700;padding:4px;}
        .btn-toggle-pass:focus{outline:2px solid #fff;outline-offset:2px;}
        .login-card button.btn-submit { width: 100%; padding: 14px; background: var(--azul-claro); color: #fff; border: none; border-radius: 50px; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 25px; transition: all 0.3s ease; }
        .login-card button.btn-submit:hover { background: #fff; color: var(--azul-profundo); transform: translateY(-2px); }
        .error { background: rgba(255, 179, 179, 0.2); color: #ffb3b3; padding: 12px; border-radius: 10px; margin-top: 20px; font-size: 0.9rem; border: 1px solid rgba(255, 179, 179, 0.3); }
        .field-error{display:block;min-height:1.2em;margin-top:6px;color:#ffb3b3;font-size:0.82rem;line-height:1.3;}
        .input-invalid{border-color:#ff8080 !important;background:rgba(255,100,100,0.08) !important;}
        .help { margin-top: 25px; font-size: 0.8rem; color: rgba(255,255,255,0.55); text-align: center; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Panel Docente</h2>
        <?php if ($error): ?><div class="error"><?php echo h($error); ?></div><?php endif; ?>
        <form method="post" action="admin-acceso-oculto.php" id="loginForm" novalidate>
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
                input.className = input.className.replace(/\binput-invalid\b/g, '') + ' input-invalid';
            } else {
                input.className = input.className.replace(/\s*\binput-invalid\b/g, '');
            }
        }
        function validarUsuario() {
            var v = usuario.value;
            if (!v) { setError(usuario, usuarioError, 'El usuario es obligatorio.'); return false; }
            if (v.length < 4 || v.length > 20) { setError(usuario, usuarioError, 'El usuario debe tener entre 4 y 20 caracteres.'); return false; }
            if (!userRegex.test(v)) { setError(usuario, usuarioError, 'Solo se permiten letras, números, punto (.), guion (-) y guion bajo (_), sin espacios.'); return false; }
            setError(usuario, usuarioError, ''); return true;
        }
        function validarClave() {
            var v = clave.value;
            if (!v) { setError(clave, claveError, 'La contraseña es obligatoria.'); return false; }
            if (v.length < 8 || v.length > 64) { setError(clave, claveError, 'La contraseña debe tener entre 8 y 64 caracteres.'); return false; }
            if (!/[a-z]/.test(v)) { setError(clave, claveError, 'Debe incluir al menos una letra minúscula.'); return false; }
            if (!/[A-Z]/.test(v)) { setError(clave, claveError, 'Debe incluir al menos una letra mayúscula.'); return false; }
            if (!/\d/.test(v)) { setError(clave, claveError, 'Debe incluir al menos un número.'); return false; }
            if (!/[@#$%&*!?._-]/.test(v)) { setError(clave, claveError, 'Debe incluir al menos un carácter especial (@#$%&*!?._-).'); return false; }
            if (!passRegex.test(v)) { setError(clave, claveError, 'La contraseña contiene caracteres no permitidos.'); return false; }
            setError(clave, claveError, ''); return true;
        }
        if (usuario.addEventListener) {
            usuario.addEventListener('input', function(){ validarUsuario(); }, false);
            usuario.addEventListener('blur', function(){ validarUsuario(); }, false);
            clave.addEventListener('input', function(){ validarClave(); }, false);
            clave.addEventListener('blur', function(){ validarClave(); }, false);
        } else if (usuario.attachEvent) {
            usuario.attachEvent('onkeyup', function(){ validarUsuario(); });
            clave.attachEvent('onkeyup', function(){ validarClave(); });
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
                if (!okUser || !okPass) { if (e && e.preventDefault) e.preventDefault(); return false; }
                return true;
            };
        }
    })();
    </script>
</body>
</html>
