<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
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

        // Imagen de la persona
        if (isset($_FILES['foto_persona']) && $_FILES['foto_persona']['error'] === UPLOAD_ERR_OK) {
            $nombreImg = basename($_FILES['foto_persona']['name']);
            $dirImg = dirname(__FILE__) . '/../data/perfiles/';
            if (!is_dir($dirImg)) {
                @mkdir($dirImg, 0755, true);
            }
            if (move_uploaded_file($_FILES['foto_persona']['tmp_name'], $dirImg . $nombreImg)) {
                $CONTENIDO['FOTO_PERSONA_ARCHIVO'] = $nombreImg;
            } else {
                $msg = 'Error al subir la imagen.';
                $ok = false;
            }
        }

        // Archivo de bibliografía
        if ($ok && isset($_FILES['biblia_archivo']) && $_FILES['biblia_archivo']['error'] === UPLOAD_ERR_OK) {
            $nombreArchivo = basename($_FILES['biblia_archivo']['name']);
            $directorio = dirname(__FILE__) . '/../data/bibliografias/';
            if (!is_dir($directorio)) {
                @mkdir($directorio, 0755, true);
            }
            if (move_uploaded_file($_FILES['biblia_archivo']['tmp_name'], $directorio . $nombreArchivo)) {
                $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] = $nombreArchivo;
            } else {
                $msg = 'Error al subir el archivo.';
                $ok = false;
            }
        }

        if ($ok) {
            if ($repository->write('config_textos', $CONTENIDO)) {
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
            $ruta = dirname(__FILE__) . '/../data/perfiles/' . $archivo;
            if (file_exists($ruta)) {
                @unlink($ruta);
            }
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
            $ruta = dirname(__FILE__) . '/../data/bibliografias/' . $archivo;
            if (file_exists($ruta)) {
                @unlink($ruta);
            }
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
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="perfiles.php" class="activo">Perfil y Cita</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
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