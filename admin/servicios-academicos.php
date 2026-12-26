<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';
$guardado_pre = $repository->read('config_textos');
if (!empty($guardado_pre) && is_array($guardado_pre)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado_pre);
}

function guardar_textos_admin($repository, &$CONTENIDO, $msgOk) {
    if ($repository->write('config_textos', $CONTENIDO)) {
        return $msgOk;
    }
    return 'No se pudo guardar la configuración.';
}

if (isset($_POST['guardar_teg'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        if (isset($_FILES['teg_pdf']) && $_FILES['teg_pdf']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['teg_pdf'], 'documentos', array('pdf'), 25 * 1024 * 1024);
            if ($subida['ok']) {
                $anterior = isset($CONTENIDO['TEG_NORMATIVA_PDF_URL']) ? $CONTENIDO['TEG_NORMATIVA_PDF_URL'] : '';
                if ($anterior !== '' && $anterior !== $subida['url']) { borrar_archivo_admin($anterior, 'documentos'); }
                $CONTENIDO['TEG_NORMATIVA_PDF_URL'] = $subida['url'];
                $msg = guardar_textos_admin($repository, $CONTENIDO, 'Normativa TEG actualizada.');
            } else {
                $msg = $subida['error'];
            }
        } else {
            $msg = 'Seleccione un archivo PDF.';
        }
    }
}

if (isset($_POST['eliminar_teg'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $archivo = isset($CONTENIDO['TEG_NORMATIVA_PDF_URL']) ? $CONTENIDO['TEG_NORMATIVA_PDF_URL'] : '';
        if ($archivo !== '') { borrar_archivo_admin($archivo, 'documentos'); }
        $CONTENIDO['TEG_NORMATIVA_PDF_URL'] = '';
        $msg = guardar_textos_admin($repository, $CONTENIDO, 'Normativa TEG eliminada.');
    }
}

if (isset($_POST['guardar_servicio'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $CONTENIDO['SERVICIO_COMUNITARIO_TEXTO'] = isset($_POST['servicio_texto']) ? trim($_POST['servicio_texto']) : '';
        if (isset($_FILES['servicio_pdf']) && $_FILES['servicio_pdf']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['servicio_pdf'], 'documentos', array('pdf'), 25 * 1024 * 1024);
            if ($subida['ok']) {
                $anterior = isset($CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL']) ? $CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL'] : '';
                if ($anterior !== '' && $anterior !== $subida['url']) { borrar_archivo_admin($anterior, 'documentos'); }
                $CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL'] = $subida['url'];
            } else {
                $msg = $subida['error'];
            }
        }
        if ($msg === '') {
            $msg = guardar_textos_admin($repository, $CONTENIDO, 'Servicio comunitario actualizado.');
        }
    }
}

if (isset($_POST['eliminar_servicio'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $archivo = isset($CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL']) ? $CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL'] : '';
        if ($archivo !== '') { borrar_archivo_admin($archivo, 'documentos'); }
        $CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL'] = '';
        $msg = guardar_textos_admin($repository, $CONTENIDO, 'PDF de servicio comunitario eliminado.');
    }
}

if (isset($_POST['guardar_campus'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $CONTENIDO['ACCESO_CAMPUS_URL'] = isset($_POST['campus_url']) ? trim($_POST['campus_url']) : '';
        $msg = guardar_textos_admin($repository, $CONTENIDO, 'Enlace de Campus Virtual actualizado.');
    }
}

$modoEditar = false;
$indiceEditar = null;
$registroEditar = array();
if (isset($_GET['editar']) && is_numeric($_GET['editar'])) { $indiceEditar = (int)$_GET['editar']; $modoEditar = true; }
if (isset($_POST['indice_editar']) && $_POST['indice_editar'] !== '') { $indiceEditar = (int)$_POST['indice_editar']; $modoEditar = true; }
$programaciones = $repository->read('programacion_docente');
if (!is_array($programaciones)) { $programaciones = array(); }
if ($modoEditar && $indiceEditar !== null && isset($programaciones[$indiceEditar])) { $registroEditar = $programaciones[$indiceEditar]; }

if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        $todos = $repository->read('programacion_docente');
        $idx = (int)$_GET['eliminar'];
        if (is_array($todos) && isset($todos[$idx]['archivo'])) { borrar_archivo_admin($todos[$idx]['archivo'], 'documentos'); }
        $repository->delete('programacion_docente', $idx);
        header('Location: servicios-academicos.php?msg=eliminado');
        exit;
    } else {
        $msg = 'Token de seguridad inválido.';
    }
}

if (isset($_POST['guardar_programacion'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $profesor = isset($_POST['profesor']) ? trim($_POST['profesor']) : '';
        $titulo = isset($_POST['titulo_plan']) ? trim($_POST['titulo_plan']) : '';
        $archivoActual = isset($_POST['archivo_actual']) ? trim($_POST['archivo_actual']) : '';
        $urlArchivo = $archivoActual;
        $errorSubida = '';
        if (isset($_FILES['plan_pdf']) && $_FILES['plan_pdf']['error'] === UPLOAD_ERR_OK) {
            $subida = subir_archivo_admin($_FILES['plan_pdf'], 'documentos', array('pdf'), 25 * 1024 * 1024);
            if ($subida['ok']) {
                $urlArchivo = $subida['url'];
                if ($archivoActual !== '' && $archivoActual !== $urlArchivo) { borrar_archivo_admin($archivoActual, 'documentos'); }
            } else {
                $errorSubida = $subida['error'];
            }
        } elseif ($urlArchivo === '' || strpos($urlArchivo, '{{') !== false) {
            $urlArchivo = '';
        }
        if ($profesor === '') {
            $msg = 'Indique el nombre del docente.';
        } elseif ($errorSubida !== '') {
            $msg = $errorSubida;
        } elseif ($urlArchivo === '') {
            $msg = 'Debe subir el PDF de planificación del docente.';
        } else {
            $registro = array('profesor' => $profesor, 'titulo' => $titulo, 'archivo' => $urlArchivo, 'actualizado' => date('c'));
            if ($modoEditar && $indiceEditar !== null) {
                $repository->update('programacion_docente', $indiceEditar, $registro);
                $msg = 'Planificación docente actualizada.';
            } else {
                $repository->append('programacion_docente', $registro);
                $msg = 'Planificación docente agregada.';
            }
            $modoEditar = false; $indiceEditar = null; $registroEditar = array();
        }
    }
}

$datos = $repository->read('config_textos');
if (!empty($datos) && is_array($datos)) { $CONTENIDO = array_merge($CONTENIDO, $datos); }
$programaciones = $repository->read('programacion_docente');
if (!is_array($programaciones)) { $programaciones = array(); }
$tegActual = isset($CONTENIDO['TEG_NORMATIVA_PDF_URL']) ? $CONTENIDO['TEG_NORMATIVA_PDF_URL'] : '';
$servicioActual = isset($CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL']) ? $CONTENIDO['SERVICIO_COMUNITARIO_PDF_URL'] : '';
$servicioTexto = isset($CONTENIDO['SERVICIO_COMUNITARIO_TEXTO']) ? $CONTENIDO['SERVICIO_COMUNITARIO_TEXTO'] : '';
$campusUrl = isset($CONTENIDO['ACCESO_CAMPUS_URL']) ? $CONTENIDO['ACCESO_CAMPUS_URL'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Servicios Académicos - Panel Docente</title>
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
                <li><a href="servicios-academicos.php" class="activo">Servicios académicos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Servicios académicos</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <p style="color:#5a6a7a; max-width:820px;">Configura los documentos y enlaces que abren los botones de Accesos Directos.</p>
            <?php if ($msg): ?><div class="<?php echo (strpos($msg, 'inválido') !== false || strpos($msg, 'No se pudo') !== false || strpos($msg, 'Debe ') !== false || strpos($msg, 'Indique') !== false) ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <div class="grupo">
                <h3>Campus Virtual (enlace)</h3>
                <form method="post" action="servicios-academicos.php">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <div class="campo"><label>URL del Campus Virtual</label><input type="text" name="campus_url" value="<?php echo h($campusUrl); ?>" placeholder="https://campusvirtualucv.org/login"></div>
                    <button type="submit" name="guardar_campus" class="btn-guardar">Guardar enlace</button>
                </form>
            </div>

            <div class="grupo">
                <h3>Normativas TEG (PDF)</h3>
                <form method="post" action="servicios-academicos.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <div class="campo">
                        <label>Archivo PDF de normativas</label>
                        <input type="file" name="teg_pdf" accept=".pdf,application/pdf">
                        <p class="nota">Este PDF se abrirá cuando el usuario toque "Normativas TEG".</p>
                        <?php if ($tegActual !== '') { $u = archivo_url($tegActual, 'documentos'); if ($u === '' && strpos($tegActual, 'http') === 0) { $u = $tegActual; } echo '<p><strong>Actual:</strong> <a href="' . h($u) . '" target="_blank">Ver PDF actual</a></p>'; } ?>
                    </div>
                    <button type="submit" name="guardar_teg" class="btn-guardar">Subir PDF de TEG</button>
                </form>
                <?php if ($tegActual !== '') { ?><form method="post" action="servicios-academicos.php" style="margin-top:10px;"><input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>"><button type="submit" name="eliminar_teg" class="btn-guardar" style="background:#c0392b;">Eliminar PDF de TEG</button></form><?php } ?>
            </div>

            <div class="grupo">
                <h3>Servicio Comunitario (PDF)</h3>
                <form method="post" action="servicios-academicos.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <div class="campo"><label>Descripción / indicaciones (opcional)</label><textarea name="servicio_texto" rows="4" placeholder="Opciones de labor social para estudiantes próximos a graduarse..."><?php echo h($servicioTexto); ?></textarea></div>
                    <div class="campo">
                        <label>Archivo PDF con opciones de labor social</label>
                        <input type="file" name="servicio_pdf" accept=".pdf,application/pdf">
                        <?php if ($servicioActual !== '') { $u = archivo_url($servicioActual, 'documentos'); if ($u === '' && strpos($servicioActual, 'http') === 0) { $u = $servicioActual; } echo '<p><strong>Actual:</strong> <a href="' . h($u) . '" target="_blank">Ver PDF actual</a></p>'; } ?>
                    </div>
                    <button type="submit" name="guardar_servicio" class="btn-guardar">Guardar Servicio Comunitario</button>
                </form>
                <?php if ($servicioActual !== '') { ?><form method="post" action="servicios-academicos.php" style="margin-top:10px;"><input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>"><button type="submit" name="eliminar_servicio" class="btn-guardar" style="background:#c0392b;">Eliminar PDF</button></form><?php } ?>
            </div>

            <div class="grupo">
                <h3>Programación Docente (PDF por profesor)</h3>
                <p class="nota">Cada profesor tendrá su PDF de planificación. En la página pública el usuario selecciona al profesor y se abre su PDF.</p>
                <form method="post" action="servicios-academicos.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="indice_editar" value="<?php echo $modoEditar ? $indiceEditar : ''; ?>">
                    <input type="hidden" name="archivo_actual" value="<?php echo isset($registroEditar['archivo']) ? h($registroEditar['archivo']) : ''; ?>">
                    <div class="campos-dobles">
                        <div class="campo"><label>Nombre del docente</label><input type="text" name="profesor" value="<?php echo isset($registroEditar['profesor']) ? h($registroEditar['profesor']) : ''; ?>" required></div>
                        <div class="campo"><label>Título / periodo (opcional)</label><input type="text" name="titulo_plan" value="<?php echo isset($registroEditar['titulo']) ? h($registroEditar['titulo']) : ''; ?>" placeholder="Ej.: Planificación 2026-1"></div>
                    </div>
                    <div class="campo">
                        <label>PDF de planificación</label>
                        <input type="file" name="plan_pdf" accept=".pdf,application/pdf" <?php echo $modoEditar ? '' : 'required'; ?>>
                        <?php if (isset($registroEditar['archivo']) && $registroEditar['archivo'] !== '') { $u = archivo_url($registroEditar['archivo'], 'documentos'); if ($u === '' && strpos($registroEditar['archivo'], 'http') === 0) { $u = $registroEditar['archivo']; } echo '<p><strong>Actual:</strong> <a href="' . h($u) . '" target="_blank">Ver PDF</a></p>'; } ?>
                    </div>
                    <button type="submit" name="guardar_programacion" class="btn-guardar"><?php echo $modoEditar ? 'Actualizar planificación' : 'Agregar docente'; ?></button>
                    <?php if ($modoEditar) { ?><a href="servicios-academicos.php" style="margin-left:12px;">Cancelar</a><?php } ?>
                </form>

                <table>
                    <thead><tr><th>Docente</th><th>Periodo / título</th><th>PDF</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php
                    if (is_array($programaciones) && count($programaciones) > 0) {
                        foreach ($programaciones as $i => $p) {
                            if (!is_array($p)) continue;
                            $u = archivo_url(isset($p['archivo']) ? $p['archivo'] : '', 'documentos');
                            if ($u === '' && !empty($p['archivo']) && strpos($p['archivo'], 'http') === 0) { $u = $p['archivo']; }
                            echo '<tr><td>' . h(isset($p['profesor']) ? $p['profesor'] : '') . '</td><td>' . h(isset($p['titulo']) ? $p['titulo'] : '') . '</td><td>' . ($u !== '' ? '<a href="' . h($u) . '" target="_blank">Abrir PDF</a>' : '—') . '</td><td class="acciones"><a href="servicios-academicos.php?editar=' . $i . '">Editar</a> <a href="servicios-academicos.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '" class="eliminar" onclick="return confirm(\'¿Eliminar esta planificación?\')">Eliminar</a></td></tr>';
                        }
                    } else {
                        echo '<tr><td colspan="4">No hay planificaciones cargadas.</td></tr>';
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
