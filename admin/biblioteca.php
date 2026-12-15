<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
requiereAdmin();

global $repository, $CONTENIDO;

$guardado = $repository->read('config_textos');
if (!empty($guardado) && is_array($guardado)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado);
}

$msg = '';
$msgError = false;

// Detectar envíos que superan post_max_size: PHP deja $_POST y $_FILES vacíos.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
    && !empty($_SERVER['CONTENT_LENGTH'])) {
    $msg = 'El archivo es demasiado grande para el servidor (límite de subida: '
        . h(ini_get('upload_max_filesize')) . '). Reduce el tamaño del archivo '
        . 'o aumenta upload_max_filesize / post_max_size en el servidor.';
    $msgError = true;
}

// Eliminar archivo de libro
if (isset($_POST['borrar_libro'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        $clave = (string)$_POST['borrar_libro'];
        $permitidas = array('LIBRO_ARCHIVO_1');
        if (in_array($clave, $permitidas, true)) {
            $valor = isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
            // eliminar físico
            if ($valor !== '' && strpos($valor, '{{') === false) {
                $ruta = dirname(__FILE__) . '/../' . $valor;
                if (file_exists($ruta) && is_file($ruta)) {
                    @unlink($ruta);
                }
            }
            $CONTENIDO[$clave] = '';
            $repository->write('config_textos', $CONTENIDO);
            $msg = 'Archivo eliminado correctamente.';
        } else {
            $msg = 'Solicitud no válida.';
            $msgError = true;
        }
    }
}

// Guardar cambios de biblioteca
if (isset($_POST['guardar_biblioteca'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        // subir archivo
        $dir = dirname(__FILE__) . '/../data/libros/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (isset($_FILES['file_libro_1']) && is_array($_FILES['file_libro_1']) && $_FILES['file_libro_1']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['file_libro_1']['error'] !== UPLOAD_ERR_OK) {
                $codigo = (int)$_FILES['file_libro_1']['error'];
                if ($codigo === UPLOAD_ERR_INI_SIZE || $codigo === UPLOAD_ERR_FORM_SIZE) {
                    $msg = 'El archivo supera el límite permitido por el servidor ('
                        . h(ini_get('upload_max_filesize')) . ').';
                } else {
                    $msg = 'Error al subir el archivo (código ' . $codigo . ').';
                }
                $msgError = true;
            } else {
                $nombreOriginal = $_FILES['file_libro_1']['name'];
                $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
                if (!in_array($ext, array('pdf', 'epub'), true)) {
                    $msg = 'Formato no permitido en "' . $nombreOriginal . '". Permitidos: PDF, EPUB.';
                    $msgError = true;
                } elseif ((int)$_FILES['file_libro_1']['size'] > 30 * 1024 * 1024) {
                    $msg = 'El archivo supera los 30 MB.';
                    $msgError = true;
                } else {
                    // borrar anterior
                    $antiguo = isset($CONTENIDO['LIBRO_ARCHIVO_1']) ? $CONTENIDO['LIBRO_ARCHIVO_1'] : '';
                    if ($antiguo !== '' && strpos($antiguo, '{{') === false) {
                        $ra = dirname(__FILE__) . '/../' . $antiguo;
                        if (file_exists($ra) && is_file($ra)) {
                            @unlink($ra);
                        }
                    }
                    $nuevo = 'libro_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
                    if (!@move_uploaded_file($_FILES['file_libro_1']['tmp_name'], $dir . $nuevo)) {
                        $msg = 'No se pudo guardar el archivo. Verifique permisos de escritura en /data/.';
                        $msgError = true;
                    } else {
                        $CONTENIDO['LIBRO_ARCHIVO_1'] = 'data/libros/' . $nuevo;
                    }
                }
            }
        }
        // textos
        foreach ($_POST as $clave => $valor) {
            if (substr($clave, 0, 3) === 'ph_') {
                $CONTENIDO[substr($clave, 3)] = is_array($valor) ? '' : $valor;
            }
        }
        $repository->write('config_textos', $CONTENIDO);
        if ($msg === '') {
            $msg = 'Libro guardado correctamente.';
        }
    }
}

/**
 * Devuelve el valor guardado de un texto de la biblioteca.
 * (Se define aquí porque no está disponible en functions.php.)
 */
function valor_contenido($clave) {
    global $CONTENIDO;
    return isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
}

$libroArchivo = isset($CONTENIDO['LIBRO_ARCHIVO_1']) ? $CONTENIDO['LIBRO_ARCHIVO_1'] : '';
$rutaLibro = dirname(__FILE__) . '/../' . $libroArchivo;
$urlLibro = ($libroArchivo !== '' && file_exists($rutaLibro)) ? '../' . $libroArchivo : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteca - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="biblioteca.php" class="activo">Biblioteca</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Biblioteca</h1>
            <a class="btn-volver" href="textos.php">← Atrás</a>
            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>
            <p class="nota">Desde aquí se sube el libro que se mostrará en la pestaña Biblioteca del sitio.</p>
            <form method="post" action="biblioteca.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <div class="campo">
                    <label>Título del libro</label>
                    <input type="text" name="ph_LIBRO_TITULO_1" value="<?php echo h(valor_contenido('LIBRO_TITULO_1')); ?>" placeholder="Ej. Cálculo I">
                </div>
                <div class="campo">
                    <label>Autor del libro</label>
                    <input type="text" name="ph_LIBRO_AUTOR_1" value="<?php echo h(valor_contenido('LIBRO_AUTOR_1')); ?>" placeholder="Ej. Stewart">
                </div>
                <div class="campo">
                    <label>Archivo del libro (PDF o EPUB, máx. 30 MB)</label>
                    <input type="file" name="file_libro_1" accept="application/pdf,application/epub+zip,.epub">
                    <?php if ($urlLibro !== ''): ?>
                        <p><strong>Archivo actual:</strong> <?php echo h(basename($libroArchivo)); ?> 
                           <a href="<?php echo h($urlLibro); ?>" target="_blank" style="color:var(--azul-claro);text-decoration:underline;">Abrir libro</a></p>
                        <button type="submit" name="borrar_libro" value="LIBRO_ARCHIVO_1" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar archivo</button>
                    <?php endif; ?>
                </div>
                <div class="campo">
                    <label>Descripción / sinopsis</label>
                    <textarea name="ph_LIBRO_DESC_1" rows="3"><?php echo h(valor_contenido('LIBRO_DESC_1')); ?></textarea>
                </div>
                <button type="submit" name="guardar_biblioteca" class="btn-guardar">Guardar libro</button>
            </form>
        </main>
    </div>
</body>
</html>
