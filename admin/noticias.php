<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository;

$msg = '';
$msgError = false;
$modoEditar = false;
$indiceEditar = null;
$registroEditar = array();

function noticia_admin_bool($valor, $defecto = false) {
    if ($valor === null) return $defecto;
    if (is_bool($valor)) return $valor;
    $s = strtolower(trim((string)$valor));
    if ($s === 't' || $s === 'true' || $s === '1' || $s === 'on' || $s === 'si' || $s === 'sí') return true;
    if ($s === 'f' || $s === 'false' || $s === '0' || $s === '') return false;
    return $defecto;
}

if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $indiceEditar = (int)$_GET['editar'];
    $modoEditar = true;
}
if (isset($_POST['indice_editar']) && $_POST['indice_editar'] !== '') {
    $indiceEditar = (int)$_POST['indice_editar'];
    $modoEditar = true;
}
$noticias = $repository->read('noticias');
if (!is_array($noticias)) { $noticias = array(); }
if ($modoEditar && $indiceEditar !== null && isset($noticias[$indiceEditar]) && is_array($noticias[$indiceEditar])) {
    $registroEditar = $noticias[$indiceEditar];
}

if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        if ($repository->delete('noticias', (int)$_GET['eliminar'])) {
            header('Location: noticias.php?msg=eliminada');
            exit;
        }
        $msg = 'No se pudo eliminar la noticia.';
        $msgError = true;
    } else {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    }
}

if (isset($_POST['guardar_noticia'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        $titulo = isset($_POST['titulo']) ? trim($_POST['titulo']) : '';
        $imagen = isset($_POST['imagen']) ? trim($_POST['imagen']) : '';
        $quitarImagen = !empty($_POST['quitar_imagen']);

        if ($quitarImagen) {
            $anterior = isset($registroEditar['imagen']) ? trim((string)$registroEditar['imagen']) : '';
            if ($anterior !== '') { borrar_archivo_admin($anterior, 'noticias'); }
            $imagen = '';
        }

        if (isset($_FILES['imagen_archivo']) && $_FILES['imagen_archivo']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin(
                $_FILES['imagen_archivo'],
                'noticias',
                array('jpg', 'jpeg', 'png', 'webp', 'gif'),
                10 * 1024 * 1024
            );
            if ($subida['ok']) {
                $anterior = isset($registroEditar['imagen']) ? trim((string)$registroEditar['imagen']) : '';
                if ($anterior !== '' && $anterior !== $subida['url']) { borrar_archivo_admin($anterior, 'noticias'); }
                $imagen = $subida['url'];
            } else {
                $msg = $subida['error'];
                $msgError = true;
            }
        }

        if ($titulo === '' && $msg === '') {
            $msg = 'Indique el título de la noticia.';
            $msgError = true;
        }

        if ($msg === '') {
            $fecha = isset($_POST['fecha']) ? trim($_POST['fecha']) : '';
            $registro = array(
                'titulo'    => $titulo,
                'categoria' => isset($_POST['categoria']) ? trim($_POST['categoria']) : '',
                'fecha'     => $fecha !== '' ? $fecha : null,
                'resumen'   => isset($_POST['resumen']) ? trim($_POST['resumen']) : '',
                'imagen'    => $imagen,
                'enlace'    => isset($_POST['enlace']) ? trim($_POST['enlace']) : '',
                'destacada' => noticia_admin_bool(isset($_POST['destacada']) ? $_POST['destacada'] : null),
                'orden'     => isset($_POST['orden']) && $_POST['orden'] !== '' ? (int)$_POST['orden'] : 0,
                'activo'    => noticia_admin_bool(isset($_POST['activo']) ? $_POST['activo'] : null, true),
            );
            $ok = ($modoEditar && $indiceEditar !== null)
                ? $repository->update('noticias', $indiceEditar, $registro)
                : $repository->append('noticias', $registro);
            if ($ok) {
                $msg = $modoEditar ? 'Noticia actualizada correctamente.' : 'Noticia agregada correctamente.';
                $modoEditar = false; $indiceEditar = null; $registroEditar = array();
            } else {
                $msg = 'No se pudo guardar la noticia.';
                $msgError = true;
            }
        }
    }
}

$noticias = $repository->read('noticias');
if (!is_array($noticias)) { $noticias = array(); }
$imgActual = isset($registroEditar['imagen']) ? trim((string)$registroEditar['imagen']) : '';
$imgSrc = ($imgActual !== '' && strpos($imgActual, '{{') === false) ? archivo_url($imgActual, 'noticias') : '';
if ($imgSrc === '' && $imgActual !== '' && strpos($imgActual, '{{') === false && strpos($imgActual, 'http') === 0) {
    $imgSrc = $imgActual;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Noticias - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <?php $paginaActiva = 'noticias.php'; include 'sidebar.php'; ?>
        <main class="admin-main">
            <h1>Cartelera Informativa / Noticias</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <p style="color:#5a6a7a; max-width:860px;">Gestione las noticias del tablón de la portada. Solo se publican las noticias con <strong>Activa</strong> marcado, ordenadas por <strong>Orden</strong> y fecha. Marque <strong>Destacada</strong> para la noticia principal del esquema clásico.</p>
            <?php if ($msg || isset($_GET['msg']) && $_GET['msg'] === 'eliminada'): ?>
                <div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg !== '' ? $msg : 'Noticia eliminada correctamente.'); ?></div>
            <?php endif; ?>

            <form method="post" action="noticias.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="indice_editar" value="<?php echo $modoEditar ? $indiceEditar : ''; ?>">
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Título</label>
                        <input type="text" name="titulo" value="<?php echo h(isset($registroEditar['titulo']) ? $registroEditar['titulo'] : ''); ?>" required>
                    </div>
                    <div class="campo">
                        <label>Categoría</label>
                        <input type="text" name="categoria" value="<?php echo h(isset($registroEditar['categoria']) ? $registroEditar['categoria'] : ''); ?>" placeholder="Ej.: Académico, Actividad, Aviso">
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Fecha</label>
                        <input type="date" name="fecha" value="<?php echo h(isset($registroEditar['fecha']) && $registroEditar['fecha'] !== '' ? substr((string)$registroEditar['fecha'], 0, 10) : ''); ?>">
                    </div>
                    <div class="campo">
                        <label>Orden (menor aparece primero)</label>
                        <input type="number" name="orden" value="<?php echo h(isset($registroEditar['orden']) ? $registroEditar['orden'] : '0'); ?>">
                    </div>
                </div>
                <div class="campo">
                    <label>Resumen</label>
                    <textarea name="resumen" rows="3"><?php echo h(isset($registroEditar['resumen']) ? $registroEditar['resumen'] : ''); ?></textarea>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Enlace del botón «Leer más» (opcional)</label>
                        <input type="text" name="enlace" value="<?php echo h(isset($registroEditar['enlace']) ? $registroEditar['enlace'] : ''); ?>" placeholder="noticias/detalle.php o https://...">
                        <p class="nota">Si se deja vacío, se abre la página de noticias.</p>
                    </div>
                    <div class="campo">
                        <label>Imagen (URL o archivo)</label>
                        <input type="text" name="imagen" value="<?php echo h($imgActual); ?>" placeholder="https://... o nombre-de-archivo.jpg">
                        <input type="file" name="imagen_archivo" accept="image/*" style="margin-top:8px;">
                        <?php if ($imgSrc !== ''): ?>
                            <p><img src="<?php echo h($imgSrc); ?>" alt="" style="max-width:180px;border-radius:8px;border:1px solid #ddd;"></p>
                            <label class="campo-check" style="font-weight:400;">
                                <input type="checkbox" name="quitar_imagen" value="1" style="width:auto;">
                                <span>Eliminar imagen al guardar</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="campos-dobles">
                    <label class="campo-check" style="font-weight:400;">
                        <input type="checkbox" name="destacada" value="1" <?php echo (!$modoEditar || noticia_admin_bool(isset($registroEditar['destacada']) ? $registroEditar['destacada'] : false)) ? 'checked' : ''; ?> style="width:auto;">
                        <span>Noticia destacada (noticia líder)</span>
                    </label>
                    <label class="campo-check" style="font-weight:400;">
                        <input type="checkbox" name="activo" value="1" <?php echo (!$modoEditar || noticia_admin_bool(isset($registroEditar['activo']) ? $registroEditar['activo'] : true, true)) ? 'checked' : ''; ?> style="width:auto;">
                        <span>Activa (visible en el sitio público)</span>
                    </label>
                </div>
                <button type="submit" name="guardar_noticia" class="btn-guardar"><?php echo $modoEditar ? 'Actualizar noticia' : 'Agregar noticia'; ?></button>
                <?php if ($modoEditar) { ?><a href="noticias.php" style="margin-left:12px;">Cancelar</a><?php } ?>
            </form>

            <table>
                <thead><tr><th>Orden</th><th>Título</th><th>Categoría</th><th>Fecha</th><th>Destacada</th><th>Activa</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php
                if (count($noticias) > 0) {
                    foreach ($noticias as $i => $n) {
                        if (!is_array($n)) continue;
                        echo '<tr>';
                        echo '<td>' . h(isset($n['orden']) ? $n['orden'] : '0') . '</td>';
                        echo '<td>' . h(isset($n['titulo']) ? $n['titulo'] : '') . '</td>';
                        echo '<td>' . h(isset($n['categoria']) ? $n['categoria'] : '') . '</td>';
                        echo '<td>' . h(isset($n['fecha']) ? substr((string)$n['fecha'], 0, 10) : '') . '</td>';
                        echo '<td>' . (noticia_admin_bool(isset($n['destacada']) ? $n['destacada'] : false) ? 'Sí' : 'No') . '</td>';
                        echo '<td>' . (noticia_admin_bool(isset($n['activo']) ? $n['activo'] : true, true) ? 'Sí' : 'No') . '</td>';
                        echo '<td class="acciones">';
                        echo '<a href="noticias.php?editar=' . $i . '">Editar</a> ';
                        echo '<a href="noticias.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '" class="eliminar" onclick="return confirm(\'¿Eliminar esta noticia?\')">Eliminar</a>';
                        echo '</td></tr>';
                    }
                } else {
                    echo '<tr><td colspan="7">No hay noticias registradas. Se mostrarán los placeholders del tablón hasta agregar la primera.</td></tr>';
                }
                ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>
