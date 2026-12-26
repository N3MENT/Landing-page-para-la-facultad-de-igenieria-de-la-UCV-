<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';

// Cargar valores guardados ANTES del POST (fusionar, no pisar otros textos)
$guardado_pre = $repository->read('config_textos');
if (!empty($guardado_pre) && is_array($guardado_pre)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado_pre);
}

if (isset($_POST['guardar_pensum'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inv�lido.';
    } else {
        if (isset($_FILES['pensum_archivo']) && $_FILES['pensum_archivo']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['pensum_archivo'], 'pensum', array('pdf', 'png', 'jpg', 'jpeg'), 20 * 1024 * 1024);
            if ($subida['ok']) {
                $CONTENIDO['PENSUM_ARCHIVO'] = $subida['url'];
                if ($repository->write('config_textos', $CONTENIDO)) {
                    $msg = 'Pensum actualizado correctamente.';
                } else {
                    $msg = 'No se pudo guardar el pensum.';
                }
            } else {
                $msg = $subida['error'];
            }
        } else {
            $msg = 'Seleccione un archivo PDF o imagen.';
        }
    }
}

if (isset($_POST['eliminar_pensum'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inv�lido.';
    } else {
        $archivo = isset($CONTENIDO['PENSUM_ARCHIVO']) ? $CONTENIDO['PENSUM_ARCHIVO'] : '';
        if ($archivo !== '') {
            borrar_archivo_admin($archivo, 'pensum');
        }
        $CONTENIDO['PENSUM_ARCHIVO'] = '';
        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Archivo de pensum eliminado.';
        } else {
            $msg = 'No se pudo eliminar el archivo.';
        }
    }
}

$datos = $repository->read('config_textos');
if ($datos) {
    $CONTENIDO = $datos;
}
$archivoActual = isset($CONTENIDO['PENSUM_ARCHIVO']) ? $CONTENIDO['PENSUM_ARCHIVO'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pensum - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Calendario / Eventos</a></li>
                <li><a href="servicios-academicos.php">Servicios académicos (PDFs)</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="galeria.php">Rese�as</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliograf�a</a></li>
                <li><a href="pensum.php" class="activo">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesi�n</a>
        </aside>
        <main class="admin-main">
            <h1>Pensum de Estudio</h1>
            <a class="btn-volver" href="index.php">? Volver al panel</a>

            <?php if ($msg): ?><div class="msg"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="pensum.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Archivo del Pensum (PDF o imagen)</h3>
                    <input type="file" name="pensum_archivo" accept=".pdf,image/*">
                    <p class="nota">Formatos admitidos: PDF, JPG, PNG, WEBP.</p>
                    <?php
                    if ($archivoActual !== '') {
                        echo '<p><strong>Archivo actual:</strong> ' . h($archivoActual) . '</p>';
                        $urlActual = archivo_url($archivoActual, 'pensum');
                        if ($urlActual !== '') {
                            echo '<p><a href="' . h($urlActual) . '" target="_blank">Ver archivo actual</a></p>';
                        }
                    }
                    ?>
                </div>

                <button type="submit" name="guardar_pensum" class="btn-guardar">Guardar Pensum</button>
            </form>

            <?php if ($archivoActual !== '') { ?>
            <form method="post" action="pensum.php" style="margin-top:10px;">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <button type="submit" name="eliminar_pensum" class="btn-guardar" style="background:#c0392b;">Eliminar archivo de pensum</button>
            </form>
            <?php } ?>
        </main>
    </div>
</body>
</html>