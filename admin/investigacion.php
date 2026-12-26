<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';
$msgError = false;

// Cargar valores guardados
$guardado = $repository->read('config_textos');
if (!empty($guardado) && is_array($guardado)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado);
}

if (isset($_POST['guardar_investigacion'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        foreach ($_POST as $clave => $valor) {
            if (substr($clave, 0, 3) === 'ph_') {
                $CONTENIDO[substr($clave, 3)] = is_array($valor) ? '' : trim($valor);
            }
        }
        if ($repository->write('config_textos', $CONTENIDO)) {
            $msg = 'Contenido de Investigación guardado correctamente.';
        } else {
            $msg = 'No se pudo guardar el contenido.';
            $msgError = true;
        }
    }
}

function inv_admin_valor($clave) {
    global $CONTENIDO;
    return isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Investigación - Panel Docente</title>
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
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="biblioteca.php">Biblioteca</a></li>
                <li><a href="investigacion.php" class="activo">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliografía</a></li>
                <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Investigación</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <a class="btn-volver" href="../investigacion.php" target="_blank" style="margin-left:8px;">Ver página →</a>

            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <p class="nota">Rellene los campos con la información del área de investigación de la facultad. Los cambios se publican en la página <strong>Investigación</strong> al recargarla.</p>

            <form method="post" action="investigacion.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Encabezado de la página</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta superior</label>
                            <input type="text" name="ph_INV_EYEBROW" value="<?php echo h(inv_admin_valor('INV_EYEBROW')); ?>" placeholder="Área de Investigación">
                        </div>
                        <div class="campo">
                            <label>Título de la página</label>
                            <input type="text" name="ph_INV_TITULO" value="<?php echo h(inv_admin_valor('INV_TITULO')); ?>" placeholder="Investigación">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Texto introductorio</label>
                        <textarea name="ph_INV_INTRO" rows="3"><?php echo h(inv_admin_valor('INV_INTRO')); ?></textarea>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Dirección de Investigación</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_INV_DIRECCION_TITULO" value="<?php echo h(inv_admin_valor('INV_DIRECCION_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo</label>
                            <input type="text" name="ph_INV_DIRECCION_SUBTITULO" value="<?php echo h(inv_admin_valor('INV_DIRECCION_SUBTITULO')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título destacado (columna izquierda)</label>
                            <input type="text" name="ph_INV_DIRECCION_LEAD_TITULO" value="<?php echo h(inv_admin_valor('INV_DIRECCION_LEAD_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Resumen destacado (columna izquierda)</label>
                            <textarea name="ph_INV_DIRECCION_LEAD" rows="3"><?php echo h(inv_admin_valor('INV_DIRECCION_LEAD')); ?></textarea>
                        </div>
                    </div>
                    <div class="campo">
                        <label>Párrafo 1</label>
                        <textarea name="ph_INV_DIRECCION_TEXTO_1" rows="5"><?php echo h(inv_admin_valor('INV_DIRECCION_TEXTO_1')); ?></textarea>
                    </div>
                    <div class="campo">
                        <label>Párrafo 2</label>
                        <textarea name="ph_INV_DIRECCION_TEXTO_2" rows="4"><?php echo h(inv_admin_valor('INV_DIRECCION_TEXTO_2')); ?></textarea>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Misión y Visión</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_INV_MV_TITULO" value="<?php echo h(inv_admin_valor('INV_MV_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo</label>
                            <input type="text" name="ph_INV_MV_SUBTITULO" value="<?php echo h(inv_admin_valor('INV_MV_SUBTITULO')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la tarjeta Misión</label>
                            <input type="text" name="ph_INV_MISION_TITULO" value="<?php echo h(inv_admin_valor('INV_MISION_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto de Misión</label>
                            <textarea name="ph_INV_MISION_TEXTO" rows="4"><?php echo h(inv_admin_valor('INV_MISION_TEXTO')); ?></textarea>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la tarjeta Visión</label>
                            <input type="text" name="ph_INV_VISION_TITULO" value="<?php echo h(inv_admin_valor('INV_VISION_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto de Visión</label>
                            <textarea name="ph_INV_VISION_TEXTO" rows="4"><?php echo h(inv_admin_valor('INV_VISION_TEXTO')); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Líneas de Investigación</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_INV_LINEAS_TITULO" value="<?php echo h(inv_admin_valor('INV_LINEAS_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto introductorio</label>
                            <textarea name="ph_INV_LINEAS_INTRO" rows="4"><?php echo h(inv_admin_valor('INV_LINEAS_INTRO')); ?></textarea>
                        </div>
                    </div>

                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Tarjeta 1 - Título</label>
                            <input type="text" name="ph_INV_LINEA_1_TITULO" value="<?php echo h(inv_admin_valor('INV_LINEA_1_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Tarjeta 1 - Texto</label>
                            <textarea name="ph_INV_LINEA_1_TEXTO" rows="3"><?php echo h(inv_admin_valor('INV_LINEA_1_TEXTO')); ?></textarea>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Tarjeta 2 - Título</label>
                            <input type="text" name="ph_INV_LINEA_2_TITULO" value="<?php echo h(inv_admin_valor('INV_LINEA_2_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Tarjeta 2 - Texto</label>
                            <textarea name="ph_INV_LINEA_2_TEXTO" rows="3"><?php echo h(inv_admin_valor('INV_LINEA_2_TEXTO')); ?></textarea>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Tarjeta 3 - Título</label>
                            <input type="text" name="ph_INV_LINEA_3_TITULO" value="<?php echo h(inv_admin_valor('INV_LINEA_3_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Tarjeta 3 - Texto</label>
                            <textarea name="ph_INV_LINEA_3_TEXTO" rows="3"><?php echo h(inv_admin_valor('INV_LINEA_3_TEXTO')); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Políticas y Objetivos</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_INV_POLITICAS_TITULO" value="<?php echo h(inv_admin_valor('INV_POLITICAS_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo</label>
                            <input type="text" name="ph_INV_POLITICAS_SUBTITULO" value="<?php echo h(inv_admin_valor('INV_POLITICAS_SUBTITULO')); ?>">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Texto de las políticas</label>
                        <textarea name="ph_INV_POLITICAS_TEXTO" rows="5"><?php echo h(inv_admin_valor('INV_POLITICAS_TEXTO')); ?></textarea>
                    </div>
                    <div class="campo">
                        <label>Título de los objetivos</label>
                        <input type="text" name="ph_INV_OBJETIVOS_TITULO" value="<?php echo h(inv_admin_valor('INV_OBJETIVOS_TITULO')); ?>">
                    </div>
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="campo">
                            <label>Objetivo <?php echo $i; ?></label>
                            <textarea name="ph_INV_OBJETIVO_<?php echo $i; ?>" rows="3"><?php echo h(inv_admin_valor('INV_OBJETIVO_' . $i)); ?></textarea>
                        </div>
                    <?php endfor; ?>
                </div>

                <button type="submit" name="guardar_investigacion" class="btn-guardar">Guardar Investigación</button>
            </form>
        </main>
    </div>
</body>
</html>
