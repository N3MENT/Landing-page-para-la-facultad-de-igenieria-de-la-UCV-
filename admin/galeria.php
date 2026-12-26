<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';

if (isset($_POST['guardar_gallery'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $galeria = array();
        for ($i = 1; $i <= 3; $i++) {
            $nombre = isset($_POST['nombre_img' . $i]) ? $_POST['nombre_img' . $i] : '';
            $resena = isset($_POST['reseña_img' . $i]) ? $_POST['reseña_img' . $i] : '';
            // Foto subida desde el panel (Supabase Storage / Blob / disco local)
            if (isset($_FILES['foto_galeria_' . $i]) && $_FILES['foto_galeria_' . $i]['error'] === UPLOAD_ERR_OK) {
                $subida = subir_archivo_admin(
                    $_FILES['foto_galeria_' . $i],
                    'galeria',
                    array('jpg', 'jpeg', 'png', 'webp', 'gif'),
                    5 * 1024 * 1024
                );
                if ($subida['ok']) {
                    $CONTENIDO['GALERIA_ARCHIVO_' . $i] = $subida['url'];
                } else {
                    $msg = $subida['error'];
                }
            }
            $galeria[] = array('nombre' => $nombre, 'reseña' => $resena);
            // Publicar nombre y reseña en el sitio
            $CONTENIDO['NOMBRE_IMAGEN_' . $i] = $nombre;
            $CONTENIDO['REESENA_' . $i] = $resena;
        }
        $ok1 = $repository->write('config_textos', $CONTENIDO);
        $ok2 = $repository->write('config_galeria', $galeria);
        if ($ok1 && $ok2) {
            $msg = 'Reseñas actualizadas correctamente.';
        } else {
            $msg = 'No se pudo guardar.';
        }
    }
}

// Cargar datos existentes
$datosGaleria = $repository->read('config_galeria');
if (is_string($datosGaleria) && $datosGaleria !== '') {
    $datosGaleria = @unserialize($datosGaleria);
}
if (!is_array($datosGaleria)) {
    $datosGaleria = array();
}
$galeria = array();
for ($i = 1; $i <= 3; $i++) {
    $item = isset($datosGaleria[$i - 1]) && is_array($datosGaleria[$i - 1]) ? $datosGaleria[$i - 1] : array();
    $galeria[$i] = array(
        'nombre' => isset($item['nombre']) ? $item['nombre'] : '',
        'reseña' => isset($item['reseña']) ? $item['reseña'] : ''
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reseñas - Panel Docente</title>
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
                <li><a href="galeria.php" class="activo">Reseñas</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Reseñas</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>

            <?php if ($msg): ?><div class="msg"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="galeria.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="grupo">
                    <h3>Reseña <?php echo $i; ?></h3>
                    <div class="campo">
                        <label>Foto</label>
                        <input type="file" name="foto_galeria_<?php echo $i; ?>" accept="image/*">
                        <?php
                        $ga = isset($CONTENIDO['GALERIA_ARCHIVO_' . $i]) ? $CONTENIDO['GALERIA_ARCHIVO_' . $i] : '';
                        $gaUrl = archivo_url($ga, 'galeria');
                        if ($gaUrl !== '') {
                            $gaSrc = (strpos($gaUrl, 'data/') === 0) ? ('../' . $gaUrl) : $gaUrl;
                            echo '<p><img src="' . h($gaSrc) . '" alt="" style="max-width:140px;border-radius:8px;border:1px solid #ddd;"></p>';
                        }
                        ?>
                    </div>
                    <div class="campo">
                        <label>Nombre</label>
                        <input type="text" name="nombre_img<?php echo $i; ?>" value="<?php echo h($galeria[$i]['nombre']); ?>">
                    </div>
                    <div class="campo">
                        <label>Reseña</label>
                        <textarea name="reseña_img<?php echo $i; ?>" rows="3"><?php echo h($galeria[$i]['reseña']); ?></textarea>
                    </div>
                </div>
                <?php endfor; ?>

                <button type="submit" name="guardar_gallery" class="btn-guardar">Guardar Reseñas</button>
            </form>

            <hr>

            <h3>Vista Previa</h3>
            <div style="background:#fff;padding:20px;border-radius:12px;margin-top:20px;">
                <p>Las fotos, nombres y reseñas se mostrarán en la sección "Reseña" de la página principal.</p>
                <pre style="background:#f4f4f4;padding:10px;border-radius:6px;font-size:0.8rem;"><?php echo h(json_encode($galeria)); ?></pre>
            </div>
        </main>
    </div>
</body>
</html>