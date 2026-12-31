<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';
$msgError = false;

function escuela_admin_valor($clave) {
    global $CONTENIDO;
    return isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
}

if (isset($_POST['guardar_escuela'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        foreach ($_POST as $clave => $valor) {
            if (substr($clave, 0, 3) === 'ph_') {
                $CONTENIDO[substr($clave, 3)] = is_array($valor) ? '' : trim((string)$valor);
            }
        }

        // Imágenes (subida opcional)
        $imagenes = array(
            'escuela_historia_imagen' => array('clave' => 'ESCUELA_HISTORIA_IMAGEN', 'exts' => array('jpg','jpeg','png','gif','webp')),
            'escuela_director_foto' => array('clave' => 'ESCUELA_DIRECTOR_FOTO', 'exts' => array('jpg','jpeg','png','gif','webp')),
            'escuela_organigrama_imagen' => array('clave' => 'ESCUELA_ORGANIGRAMA_IMAGEN', 'exts' => array('jpg','jpeg','png','gif','webp','svg')),
        );
        foreach ($imagenes as $campo => $cfg) {
            if (isset($_FILES[$campo]) && $_FILES[$campo]['error'] === UPLOAD_ERR_OK) {
                $res = subir_archivo_admin($_FILES[$campo], 'general', $cfg['exts']);
                if ($res['ok']) {
                    $CONTENIDO[$cfg['clave']] = $res['url'];
                } else {
                    $msg = $res['error'];
                    $msgError = true;
                }
            } elseif (isset($_POST['url_' . $campo])) {
                $url = trim((string)$_POST['url_' . $campo]);
                if ($url !== '') {
                    $CONTENIDO[$cfg['clave']] = $url;
                }
            }
        }

        if (!$msgError) {
            if ($repository->write('config_textos', $CONTENIDO)) {
                admin_overrides_guardar_cambios($CONTENIDO);
                $msg = 'Contenido de "La Escuela" guardado correctamente.';
            } else {
                $msg = 'No se pudo guardar el contenido.';
                $msgError = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>La Escuela - Panel Docente</title>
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
            <h1>La Escuela</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <a class="btn-volver" href="../la-escuela.php" target="_blank" style="margin-left:8px;">Ver página ↗</a>

            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <p class="nota">Edita la información institucional de la página <strong>La Escuela</strong> (historia, misión, visión, autoridades y directorio).</p>

            <form method="post" action="la-escuela.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Encabezado</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título</label><input type="text" name="ph_ESCUELA_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_TITULO')); ?>"></div>
                        <div class="campo"><label>Subtítulo</label><input type="text" name="ph_ESCUELA_SUBTITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_SUBTITULO')); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Reseña Histórica</h3>
                    <div class="campo"><label>Título de la sección</label><input type="text" name="ph_ESCUELA_HISTORIA_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_HISTORIA_TITULO')); ?>"></div>
                    <div class="campo"><label>Párrafo 1</label><textarea name="ph_ESCUELA_HISTORIA_TEXTO_1" rows="4"><?php echo h(escuela_admin_valor('ESCUELA_HISTORIA_TEXTO_1')); ?></textarea></div>
                    <div class="campo"><label>Párrafo 2</label><textarea name="ph_ESCUELA_HISTORIA_TEXTO_2" rows="4"><?php echo h(escuela_admin_valor('ESCUELA_HISTORIA_TEXTO_2')); ?></textarea></div>
                    <div class="campo"><label>Párrafo 3</label><textarea name="ph_ESCUELA_HISTORIA_TEXTO_3" rows="4"><?php echo h(escuela_admin_valor('ESCUELA_HISTORIA_TEXTO_3')); ?></textarea></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Imagen histórica (subir archivo)</label><input type="file" name="escuela_historia_imagen" accept="image/*"></div>
                        <div class="campo"><label>o URL de imagen</label><input type="text" name="url_escuela_historia_imagen" value="<?php echo h(escuela_admin_valor('ESCUELA_HISTORIA_IMAGEN')); ?>" placeholder="https://... o uploads/..."></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Misión, Visión y Objetivos</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título Misión</label><input type="text" name="ph_ESCUELA_MISION_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_MISION_TITULO')); ?>"></div>
                        <div class="campo"><label>Título Visión</label><input type="text" name="ph_ESCUELA_VISION_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_VISION_TITULO')); ?>"></div>
                    </div>
                    <div class="campo"><label>Misión</label><textarea name="ph_ESCUELA_MISION" rows="3"><?php echo h(escuela_admin_valor('ESCUELA_MISION')); ?></textarea></div>
                    <div class="campo"><label>Visión</label><textarea name="ph_ESCUELA_VISION" rows="3"><?php echo h(escuela_admin_valor('ESCUELA_VISION')); ?></textarea></div>
                    <div class="campo"><label>Título Objetivos</label><input type="text" name="ph_ESCUELA_OBJETIVOS_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_OBJETIVOS_TITULO')); ?>"></div>
                    <div class="campo"><label>Objetivo 1</label><input type="text" name="ph_ESCUELA_OBJETIVO_1" value="<?php echo h(escuela_admin_valor('ESCUELA_OBJETIVO_1')); ?>"></div>
                    <div class="campo"><label>Objetivo 2</label><input type="text" name="ph_ESCUELA_OBJETIVO_2" value="<?php echo h(escuela_admin_valor('ESCUELA_OBJETIVO_2')); ?>"></div>
                    <div class="campo"><label>Objetivo 3</label><input type="text" name="ph_ESCUELA_OBJETIVO_3" value="<?php echo h(escuela_admin_valor('ESCUELA_OBJETIVO_3')); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Autoridades</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título de la sección</label><input type="text" name="ph_ESCUELA_AUTORIDADES_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_AUTORIDADES_TITULO')); ?>"></div>
                        <div class="campo"><label>Subtítulo</label><input type="text" name="ph_ESCUELA_AUTORIDADES_SUBTITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_AUTORIDADES_SUBTITULO')); ?>"></div>
                    </div>
                    <h4 style="margin:18px 0 10px;color:var(--azul-profundo);">Dirección de Escuela</h4>
                    <div class="campos-dobles">
                        <div class="campo"><label>Cargo</label><input type="text" name="ph_ESCUELA_DIRECTOR_CARGO" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTOR_CARGO')); ?>"></div>
                        <div class="campo"><label>Nombre</label><input type="text" name="ph_ESCUELA_DIRECTOR_NOMBRE" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTOR_NOMBRE')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Correo</label><input type="text" name="ph_ESCUELA_DIRECTOR_CORREO" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTOR_CORREO')); ?>"></div>
                        <div class="campo"><label>Ubicación</label><input type="text" name="ph_ESCUELA_DIRECTOR_UBICACION" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTOR_UBICACION')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Foto director(a) (subir archivo)</label><input type="file" name="escuela_director_foto" accept="image/*"></div>
                        <div class="campo"><label>o URL de foto</label><input type="text" name="url_escuela_director_foto" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTOR_FOTO')); ?>" placeholder="https://... o uploads/..."></div>
                    </div>

                    <h4 style="margin:18px 0 10px;color:var(--azul-profundo);">Jefes de Departamento</h4>
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="campos-dobles" style="margin-bottom:8px;">
                            <div class="campo"><label>Jefe <?php echo $i; ?> - Cargo</label><input type="text" name="ph_ESCUELA_JEFE_<?php echo $i; ?>_CARGO" value="<?php echo h(escuela_admin_valor('ESCUELA_JEFE_'.$i.'_CARGO')); ?>"></div>
                            <div class="campo"><label>Jefe <?php echo $i; ?> - Nombre</label><input type="text" name="ph_ESCUELA_JEFE_<?php echo $i; ?>_NOMBRE" value="<?php echo h(escuela_admin_valor('ESCUELA_JEFE_'.$i.'_NOMBRE')); ?>"></div>
                        </div>
                        <div class="campo" style="margin-bottom:14px;"><label>Jefe <?php echo $i; ?> - Correo</label><input type="text" name="ph_ESCUELA_JEFE_<?php echo $i; ?>_CORREO" value="<?php echo h(escuela_admin_valor('ESCUELA_JEFE_'.$i.'_CORREO')); ?>"></div>
                    <?php endfor; ?>

                    <h4 style="margin:18px 0 10px;color:var(--azul-profundo);">Coordinadores de Área</h4>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="campos-dobles" style="margin-bottom:8px;">
                            <div class="campo"><label>Coord. <?php echo $i; ?> - Cargo</label><input type="text" name="ph_ESCUELA_COORD_<?php echo $i; ?>_CARGO" value="<?php echo h(escuela_admin_valor('ESCUELA_COORD_'.$i.'_CARGO')); ?>"></div>
                            <div class="campo"><label>Coord. <?php echo $i; ?> - Nombre</label><input type="text" name="ph_ESCUELA_COORD_<?php echo $i; ?>_NOMBRE" value="<?php echo h(escuela_admin_valor('ESCUELA_COORD_'.$i.'_NOMBRE')); ?>"></div>
                        </div>
                        <div class="campo" style="margin-bottom:14px;"><label>Coord. <?php echo $i; ?> - Correo</label><input type="text" name="ph_ESCUELA_COORD_<?php echo $i; ?>_CORREO" value="<?php echo h(escuela_admin_valor('ESCUELA_COORD_'.$i.'_CORREO')); ?>"></div>
                    <?php endfor; ?>
                </div>

                <div class="grupo">
                    <h3>Organigrama y Directorio</h3>
                    <div class="campo"><label>Título de la sección</label><input type="text" name="ph_ESCUELA_ORGANIGRAMA_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_ORGANIGRAMA_TITULO')); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Organigrama (subir imagen/SVG/PNG)</label><input type="file" name="escuela_organigrama_imagen" accept="image/*,.svg"></div>
                        <div class="campo"><label>o URL del organigrama</label><input type="text" name="url_escuela_organigrama_imagen" value="<?php echo h(escuela_admin_valor('ESCUELA_ORGANIGRAMA_IMAGEN')); ?>" placeholder="https://... o uploads/..."></div>
                    </div>
                    <div class="campo"><label>Título del directorio</label><input type="text" name="ph_ESCUELA_DIRECTORIO_TITULO" value="<?php echo h(escuela_admin_valor('ESCUELA_DIRECTORIO_TITULO')); ?>"></div>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <h4 style="margin:14px 0 8px;color:var(--azul-profundo);">Oficina <?php echo $i; ?></h4>
                        <div class="campo"><label>Nombre</label><input type="text" name="ph_ESCUELA_OFICINA_<?php echo $i; ?>_NOMBRE" value="<?php echo h(escuela_admin_valor('ESCUELA_OFICINA_'.$i.'_NOMBRE')); ?>"></div>
                        <div class="campos-dobles">
                            <div class="campo"><label>Correo</label><input type="text" name="ph_ESCUELA_OFICINA_<?php echo $i; ?>_CORREO" value="<?php echo h(escuela_admin_valor('ESCUELA_OFICINA_'.$i.'_CORREO')); ?>"></div>
                            <div class="campo"><label>Horario</label><input type="text" name="ph_ESCUELA_OFICINA_<?php echo $i; ?>_HORARIO" value="<?php echo h(escuela_admin_valor('ESCUELA_OFICINA_'.$i.'_HORARIO')); ?>"></div>
                        </div>
                    <?php endfor; ?>
                </div>

                <button type="submit" name="guardar_escuela" class="btn-guardar">Guardar cambios</button>
            </form>
        </main>
    </div>
</body>
</html>
