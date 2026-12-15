<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';

// Cargar valores guardados
$guardado = $repository->read('config_textos');
if (!empty($guardado) && is_array($guardado)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado);
}

if (isset($_POST['guardar_departamentos'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $CONTENIDO['DEPARTAMENTOS_TITULO'] = isset($_POST['departamentos_titulo']) ? trim($_POST['departamentos_titulo']) : '';

        $dirImg = dirname(__FILE__) . '/../data/departamentos/';
        if (!is_dir($dirImg)) {
            @mkdir($dirImg, 0755, true);
        }

        for ($i = 1; $i <= 6; $i++) {
            $nombre = isset($_POST['nombre_dep' . $i]) ? trim($_POST['nombre_dep' . $i]) : '';
            $CONTENIDO['DEPARTAMENTO_NOMBRE_' . $i] = $nombre;

            // Imagen subida desde el panel
            if (isset($_FILES['foto_dep' . $i]) && $_FILES['foto_dep' . $i]['error'] === UPLOAD_ERR_OK) {
                $nombreImg = basename($_FILES['foto_dep' . $i]['name']);
                if (move_uploaded_file($_FILES['foto_dep' . $i]['tmp_name'], $dirImg . $nombreImg)) {
                    $CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $i] = $nombreImg;
                }
            }
        }

        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Departamentos actualizados correctamente.';
        } else {
            $msg = 'No se pudo guardar.';
        }
    }
}

// Eliminar imagen de un departamento
if (isset($_POST['eliminar_foto']) && is_numeric($_POST['eliminar_foto'])) {
    $idx = (int)$_POST['eliminar_foto'];
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $archivo = isset($CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $idx]) ? $CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $idx] : '';
        if ($archivo !== '') {
            $ruta = dirname(__FILE__) . '/../data/departamentos/' . $archivo;
            if (file_exists($ruta)) {
                @unlink($ruta);
            }
        }
        $CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $idx] = '';
        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Imagen eliminada.';
        } else {
            $msg = 'No se pudo eliminar la imagen.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Departamentos - Panel Docente</title>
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
                <li><a href="departamentos.php" class="activo">Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliografía</a></li>
                <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Departamentos</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>

            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false || strpos($msg, 'No se pudo') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <p class="nota">Se muestran 6 departamentos en la landing (grilla 3×2). Cada uno con imagen y nombre.</p>

            <form method="post" action="departamentos.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Título de la sección</h3>
                    <div class="campo">
                        <input type="text" name="departamentos_titulo" value="<?php echo h(isset($CONTENIDO['DEPARTAMENTOS_TITULO']) ? $CONTENIDO['DEPARTAMENTOS_TITULO'] : ''); ?>" placeholder="{{DEPARTAMENTOS_TITULO}}">
                    </div>
                </div>

                <?php for ($i = 1; $i <= 6; $i++): ?>
                <div class="grupo">
                    <h3>Departamento <?php echo $i; ?></h3>
                    <div class="campo">
                        <label>Nombre</label>
                        <input type="text" name="nombre_dep<?php echo $i; ?>" value="<?php echo h(isset($CONTENIDO['DEPARTAMENTO_NOMBRE_' . $i]) ? $CONTENIDO['DEPARTAMENTO_NOMBRE_' . $i] : ''); ?>" placeholder="{{DEPARTAMENTO_NOMBRE_<?php echo $i; ?>}}">
                    </div>
                    <div class="campo">
                        <label>Imagen / Ícono</label>
                        <input type="file" name="foto_dep<?php echo $i; ?>" accept="image/*">
                        <?php
                        $ga = isset($CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $i]) ? $CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $i] : '';
                        if ($ga !== '' && file_exists(dirname(__FILE__) . '/../data/departamentos/' . $ga)) {
                            echo '<p style="margin:8px 0;"><img src="../data/departamentos/' . h(rawurlencode($ga)) . '" alt="" style="max-width:140px;border-radius:8px;border:1px solid #ddd;"></p>';
                            echo '<form method="post" action="departamentos.php" style="display:inline;">';
                            echo '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
                            echo '<input type="hidden" name="eliminar_foto" value="' . $i . '">';
                            echo '<button type="submit" class="btn-guardar" style="background:#c0392b;">Eliminar imagen</button>';
                            echo '</form>';
                        } else {
                            echo '<p class="nota">Sin imagen. Se usará el placeholder {{DEPARTAMENTO_IMG_' . $i . '}}.</p>';
                        }
                        ?>
                    </div>
                </div>
                <?php endfor; ?>

                <button type="submit" name="guardar_departamentos" class="btn-guardar">Guardar Departamentos</button>
            </form>
        </main>
    </div>
</body>
</html>
