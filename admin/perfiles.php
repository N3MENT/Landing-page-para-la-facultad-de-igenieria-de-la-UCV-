<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';

// Manejo del formulario de guardar
if (isset($_POST['guardar_perfil'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $CONTENIDO['NOMBRE_PERSONA'] = isset($_POST['nombre_persona']) ? $_POST['nombre_persona'] : '';
        $ok = true;

        // Imagen de la persona (Supabase Storage / Blob / disco local)
        if (isset($_FILES['foto_persona']) && $_FILES['foto_persona']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['foto_persona'], 'perfiles', array('jpg', 'jpeg', 'png', 'webp', 'gif'), 5 * 1024 * 1024);
            if ($subida['ok']) {
                $CONTENIDO['FOTO_PERSONA_ARCHIVO'] = $subida['url'];
            } else {
                $msg = $subida['error'];
                $ok = false;
            }
        }

        // Archivo de bibliografía
        if ($ok && isset($_FILES['biblia_archivo']) && $_FILES['biblia_archivo']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['biblia_archivo'], 'bibliografias', array('pdf', 'doc', 'docx', 'txt', 'odt'), 10 * 1024 * 1024);
            if ($subida['ok']) {
                $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] = $subida['url'];
            } else {
                $msg = $subida['error'];
                $ok = false;
            }
        }

        if ($ok) {
            if ($repository->write('config_textos', $CONTENIDO)) {
                admin_overrides_guardar_cambios($CONTENIDO);
                $msg = 'Perfil actualizado correctamente.';
            } else {
                $msg = 'No se pudo guardar el perfil.';
            }
        }
    }
}

// Eliminar imagen de la persona
if (isset($_POST['eliminar_foto_persona'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $archivo = isset($CONTENIDO['FOTO_PERSONA_ARCHIVO']) ? $CONTENIDO['FOTO_PERSONA_ARCHIVO'] : '';
        if ($archivo !== '') {
            borrar_archivo_admin($archivo, 'perfiles');
        }
        $CONTENIDO['FOTO_PERSONA_ARCHIVO'] = '';
        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Imagen eliminada.';
        } else {
            $msg = 'No se pudo eliminar la imagen.';
        }
    }
}

// Eliminar archivo de bibliografía
if (isset($_POST['eliminar_bibliografia'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $archivo = isset($CONTENIDO['BIBLIOGRAFIA_ARCHIVO']) ? $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] : '';
        if ($archivo !== '') {
            borrar_archivo_admin($archivo, 'bibliografias');
        }
        $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] = '';
        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Archivo de bibliografía eliminado.';
        } else {
            $msg = 'No se pudo eliminar el archivo.';
        }
    }
}

// Cargar datos existentes
$datos = $repository->read('config_textos');
if ($datos) {
    $CONTENIDO = $datos;
} else {
    $CONTENIDO = array();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perfil y Cita - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <?php include 'sidebar.php'; ?>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Cita Destacada y Perfil</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>

            <?php if ($msg): ?><div class="msg"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="perfiles.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Nombre de la Persona</h3>
                    <input type="text" name="nombre_persona" value="<?php echo h(isset($CONTENIDO['NOMBRE_PERSONA']) ? $CONTENIDO['NOMBRE_PERSONA'] : ''); ?>" required>
                </div>
                <div class="grupo">
                    <h3>Cita Destacada</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Texto de la cita</label>
                            <textarea name="ph_CITA_DESTACADA" rows="3"><?php echo h(isset($CONTENIDO['CITA_DESTACADA']) ? $CONTENIDO['CITA_DESTACADA'] : ''); ?></textarea>
                        </div>
                        <div class="campo">
                            <label>Autor de la cita</label>
                            <input type="text" name="ph_AUTOR_CITA" value="<?php echo h(isset($CONTENIDO['AUTOR_CITA']) ? $CONTENIDO['AUTOR_CITA'] : ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="grupo">
                    <h3>Enlace del Perfil</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Enlace del perfil</label>
                            <input type="text" name="ph_ENLACE_PERFIL" value="<?php echo h(isset($CONTENIDO['ENLACE_PERFIL']) ? $CONTENIDO['ENLACE_PERFIL'] : ''); ?>" placeholder="#perfil">
                        </div>
                        <div class="campo">
                            <label>Biografía (texto largo)</label>
                            <textarea name="ph_BIOGRAFIA" rows="4"><?php echo h(isset($CONTENIDO['BIOGRAFIA']) ? $CONTENIDO['BIOGRAFIA'] : ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Imagen de la Persona</h3>
                    <input type="file" name="foto_persona" accept="image/*">
                    <p class="nota">Formatos admitidos: JPG, PNG, GIF, WEBP</p>
                    <?php
                    $fotoActual = isset($CONTENIDO['FOTO_PERSONA_ARCHIVO']) ? $CONTENIDO['FOTO_PERSONA_ARCHIVO'] : '';
                    if ($fotoActual !== '') {
                        echo '<p><strong>Imagen actual:</strong> ' . h($fotoActual) . '</p>';
                        echo '<p><img src="../data/perfiles/' . h(rawurlencode($fotoActual)) . '" alt="Foto" style="max-width:180px;border-radius:8px;border:1px solid #ddd;"></p>';
                    }
                    ?>
                </div>

                <div class="grupo">
                    <h3>Bibliografía (archivo)</h3>
                    <input type="file" name="biblia_archivo" accept=".pdf,.doc,.docx,.txt">
                    <p class="nota">Formatos admitidos: PDF, DOC, DOCX, TXT</p>
                    <?php
                    $archivoActual = isset($CONTENIDO['BIBLIOGRAFIA_ARCHIVO']) ? $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] : '';
                    if ($archivoActual !== '') {
                        echo '<p><strong>Archivo actual:</strong> ' . h($archivoActual) . '</p>';
                    }
                    ?>
                </div>

                <button type="submit" name="guardar_perfil" class="btn-guardar">Guardar Perfil</button>
            </form>

            <?php
            $fotoActual = isset($CONTENIDO['FOTO_PERSONA_ARCHIVO']) ? $CONTENIDO['FOTO_PERSONA_ARCHIVO'] : '';
            if ($fotoActual !== '') {
            ?>
            <form method="post" action="perfiles.php" style="margin-top:10px;">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <button type="submit" name="eliminar_foto_persona" class="btn-guardar" style="background:#c0392b;">Eliminar imagen de la persona</button>
            </form>
            <?php } ?>

            <?php
            $archivoActual = isset($CONTENIDO['BIBLIOGRAFIA_ARCHIVO']) ? $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] : '';
            if ($archivoActual !== '') {
            ?>
            <form method="post" action="perfiles.php" style="margin-top:10px;">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <button type="submit" name="eliminar_bibliografia" class="btn-guardar" style="background:#c0392b;">Eliminar archivo de bibliografía</button>
            </form>
            <?php } ?>

            <hr>

            <h3>Vista Previa en Landing Page</h3>
            <p>Los datos anteriores se mostrarán en la sección de perfil de la página principal.</p>
            <pre style="background:#f4f4f4;padding:10px;border-radius:6px;font-size:0.8rem;white-space:pre-wrap;"><?php echo h(json_encode($CONTENIDO)); ?></pre>
        </main>
    </div>
</body>
</html>