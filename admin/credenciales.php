<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
requiereAdmin();

$msg = '';
$msg_tipo = 'ok';
$configPath = dirname(__FILE__) . '/../config/config.php';

if (isset($_POST['guardar_credenciales'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Solicitud inválida. Recargue la página e intente de nuevo.';
        $msg_tipo = 'error';
    } else {
        $nuevoUser = trim(isset($_POST['nuevo_usuario']) ? $_POST['nuevo_usuario'] : '');
        $nuevoPass = isset($_POST['nueva_clave']) ? (string)$_POST['nueva_clave'] : '';
        $confirmPass = isset($_POST['confirmar_clave']) ? (string)$_POST['confirmar_clave'] : '';

        $user_ok = (bool)preg_match('/^[a-zA-Z0-9._-]{4,20}$/', $nuevoUser);
        $pass_ok = (strlen($nuevoPass) >= 8 && strlen($nuevoPass) <= 64
            && preg_match('/[a-z]/', $nuevoPass)
            && preg_match('/[A-Z]/', $nuevoPass)
            && preg_match('/\d/', $nuevoPass)
            && preg_match('/[@#$%&*!?._-]/', $nuevoPass)
            && preg_match('/^[A-Za-z\d@#$%&*!?._-]{8,64}$/', $nuevoPass));

        if (!$user_ok) {
            $msg = 'El usuario debe tener 4-20 caracteres y solo puede contener letras, números, punto (.), guion (-) y guion bajo (_).';
            $msg_tipo = 'error';
        } elseif (!$pass_ok) {
            $msg = 'La contraseña debe tener 8-64 caracteres e incluir mayúscula, minúscula, número y un carácter especial (@#$%&*!?._-).';
            $msg_tipo = 'error';
        } elseif ($nuevoPass !== $confirmPass) {
            $msg = 'Las contraseñas no coinciden.';
            $msg_tipo = 'error';
        } else {
            // Guardar credenciales en el repositorio (Supabase / BD / JSON local).
            // Nunca se reescribe config.php: en Vercel el FS es de solo lectura
            // y el regex además nunca coincidía con el formato real del archivo.
            global $repository;
            if (!$repository) {
                $msg = 'No hay un almacén de datos disponible.';
                $msg_tipo = 'error';
            } else {
                $nuevoHash = password_hash($nuevoPass, PASSWORD_BCRYPT);
                if ($nuevoHash === false || $nuevoHash === null) {
                    $msg = 'No se pudo generar el hash de la contraseña.';
                    $msg_tipo = 'error';
                } else {
                    $guardado = false;
                    try {
                        $guardado = $repository->write('credenciales', [
                            'usuario' => $nuevoUser,
                            'pass_hash' => $nuevoHash,
                            'actualizado_en' => date('Y-m-d H:i:s'),
                        ]);
                    } catch (Exception $e) {
                        error_log('credenciales.php: ' . $e->getMessage());
                    }

                    if ($guardado) {
                        // Cerrar sesión actual para forzar re-login
                        $_SESSION = array();
                        if (session_id() !== '') {
                            session_destroy();
                        }
                        header('Location: login.php?credenciales_cambiadas=1');
                        exit;
                    } else {
                        $msg = 'No se pudieron guardar las credenciales. Verifique la conexión con la base de datos.';
                        $msg_tipo = 'error';
                    }
                }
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
    <title>Cambiar Credenciales - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .field-error{display:block;min-height:1.2em;margin-top:6px;color:#c0392b;font-size:0.82rem;line-height:1.3;}
        .input-invalid{border-color:#c0392b !important;background:#fff8f8 !important;}
        .input-wrap{position:relative;}
        .input-wrap input{padding-right:52px;}
        .btn-toggle-pass{position:absolute;right:10px;top:50%;margin-top:-14px;border:none;background:transparent;color:#34495e;cursor:pointer;font-size:0.8rem;font-weight:700;padding:4px;}
        .msg-error{background:#ffe6e6;color:#b00;border:1px solid #f2caca;padding:10px;border-radius:6px;margin:10px 0;}
    </style>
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
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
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
                <div class="<?php echo $msg_tipo === 'error' ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div>
            <?php endif; ?>

            <form method="post" action="credenciales.php" id="credForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">

                <div class="campo">
                    <label for="nuevo_usuario">Nuevo Usuario</label>
                    <input type="text" name="nuevo_usuario" id="nuevo_usuario" required
                           autocomplete="username" minlength="4" maxlength="20"
                           pattern="^[a-zA-Z0-9._-]{4,20}$"
                           value="<?php echo isset($_POST['nuevo_usuario']) ? h($_POST['nuevo_usuario']) : ''; ?>">
                    <small class="field-error" id="usuario-error" aria-live="polite"></small>
                </div>

                <div class="campo">
                    <label for="nueva_clave">Nueva Contraseña</label>
                    <div class="input-wrap">
                        <input type="password" name="nueva_clave" id="nueva_clave" required
                               autocomplete="new-password" minlength="8" maxlength="64">
                        <button type="button" class="btn-toggle-pass" id="toggleNueva" aria-label="Mostrar contraseña" aria-pressed="false">Ver</button>
                    </div>
                    <small class="field-error" id="clave-error" aria-live="polite"></small>
                </div>

                <div class="campo">
                    <label for="confirmar_clave">Confirmar Contraseña</label>
                    <div class="input-wrap">
                        <input type="password" name="confirmar_clave" id="confirmar_clave" required
                               autocomplete="new-password" minlength="8" maxlength="64">
                        <button type="button" class="btn-toggle-pass" id="toggleConfirm" aria-label="Mostrar contraseña" aria-pressed="false">Ver</button>
                    </div>
                    <small class="field-error" id="confirm-error" aria-live="polite"></small>
                </div>

                <div class="nota">
                    La contraseña debe tener entre 8 y 64 caracteres e incluir mayúscula, minúscula, número y un carácter especial (@#$%&*!?._-).
                </div>
                <button type="submit" name="guardar_credenciales" class="btn-guardar">Guardar Cambios</button>
            </form>
        </main>
    </div>

    <script>
    (function () {
        var usuario = document.getElementById('nuevo_usuario');
        var clave = document.getElementById('nueva_clave');
        var confirm = document.getElementById('confirmar_clave');
        var usuarioError = document.getElementById('usuario-error');
        var claveError = document.getElementById('clave-error');
        var confirmError = document.getElementById('confirm-error');
        var form = document.getElementById('credForm');
        var userRegex = /^[a-zA-Z0-9._-]{4,20}$/;
        var passRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%&*!?._-])[A-Za-z\d@#$%&*!?._-]{8,64}$/;

        function setError(input, el, msg) {
            el.innerHTML = msg ? msg : '';
            if (msg) { input.className = input.className.replace(/\binput-invalid\b/g, '') + ' input-invalid'; }
            else { input.className = input.className.replace(/\s*\binput-invalid\b/g, ''); }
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
        function validarConfirm() {
            var v = confirm.value;
            if (!v) { setError(confirm, confirmError, 'Debe confirmar la contraseña.'); return false; }
            if (v !== clave.value) { setError(confirm, confirmError, 'Las contraseñas no coinciden.'); return false; }
            setError(confirm, confirmError, ''); return true;
        }
        function bind(input, fn) {
            if (input.addEventListener) {
                input.addEventListener('input', function(){ fn(); }, false);
                input.addEventListener('blur', function(){ fn(); }, false);
            } else if (input.attachEvent) {
                input.attachEvent('onkeyup', function(){ fn(); });
            }
        }
        bind(usuario, validarUsuario);
        bind(clave, function(){ validarClave(); if (confirm.value) validarConfirm(); });
        bind(confirm, validarConfirm);

        function setupToggle(btnId, input) {
            var btn = document.getElementById(btnId);
            if (!btn) return;
            btn.onclick = function () {
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                btn.innerHTML = isHidden ? 'Ocultar' : 'Ver';
                btn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
                btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            };
        }
        setupToggle('toggleNueva', clave);
        setupToggle('toggleConfirm', confirm);

        if (form) {
            form.onsubmit = function (e) {
                var a = validarUsuario(), b = validarClave(), c = validarConfirm();
                if (!a || !b || !c) { if (e && e.preventDefault) e.preventDefault(); return false; }
                return true;
            };
        }
    })();
    </script>
</body>
</html>
