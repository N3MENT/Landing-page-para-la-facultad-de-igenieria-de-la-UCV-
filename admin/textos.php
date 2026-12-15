<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
requiereAdmin();

global $repository, $CONTENIDO, $CARRERAS, $TRIMESTRES;

$msg = '';
$msgError = false;

// Cargar valores guardados desde el repositorio (JSON o BD)
$guardado = $repository->read('config_textos');
if (!empty($guardado) && is_array($guardado)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado);
}
$c = $repository->read('config_carreras');
if (!empty($c) && is_array($c)) {
    $CARRERAS = array_values(array_filter($c));
}
$t = $repository->read('config_trimestres');
if (!empty($t) && is_array($t)) {
    $TRIMESTRES = array_values(array_filter($t));
}

/**
 * Guarda un archivo subido desde el panel y devuelve la ruta relativa
 * que se almacena en $CONTENIDO (ej: data/uploads/up_xxx.jpg).
 */
function guardar_subida($campo, $extensiones, $maxBytes, $subcarpeta) {
    if (!isset($_FILES[$campo]) || !is_array($_FILES[$campo])) {
        return array(false, '');
    }
    if ($_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return array(false, '');
    }
    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        return array(false, 'Error al subir el archivo (código ' . (int)$_FILES[$campo]['error'] . '). Verifique el tamaño permitido por el servidor.');
    }
    $nombreOriginal = $_FILES[$campo]['name'];
    $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
    if (!in_array($ext, $extensiones, true)) {
        return array(false, 'Formato no permitido en "' . $nombreOriginal . '". Permitidos: ' . implode(', ', $extensiones) . '.');
    }
    if ((int)$_FILES[$campo]['size'] > $maxBytes) {
        return array(false, 'El archivo "' . $nombreOriginal . '" supera el tamaño máximo permitido.');
    }
    $dir = dirname(__FILE__) . '/../data/' . $subcarpeta . '/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $nuevo = 'up_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
    if (!@move_uploaded_file($_FILES[$campo]['tmp_name'], $dir . $nuevo)) {
        return array(false, 'No se pudo mover el archivo subido. Verifique permisos de escritura en /data/.');
    }
    return array(true, $nuevo);
}

/**
 * Elimina el archivo físico de una clave de contenido si es un archivo local.
 */
function eliminar_archivo_contenido($clave, $valor) {
    if ($valor === '' || strpos($valor, '{{') !== false) {
        return;
    }
    $baseData = dirname(__FILE__) . '/../';
    $ruta = '';
    if (strpos($valor, 'data/uploads/') === 0 || strpos($valor, 'data/libros/') === 0) {
        $ruta = $baseData . $valor;
    } elseif (strpos($clave, 'GALERIA_ARCHIVO_') === 0) {
        $ruta = $baseData . 'data/galeria/' . basename($valor);
    }
    if ($ruta !== '' && file_exists($ruta) && is_file($ruta)) {
        @unlink($ruta);
    }
}

// Eliminar una imagen/video concreta (botón por cada noticia, hero, galería)
if (isset($_POST['borrar_imagen'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        $clave = (string)$_POST['borrar_imagen'];
        $permitidas = array(
            'HERO_IMAGEN_URL', 'HERO_VIDEO_URL',
            'NOTICIA_LIDER_IMG', 'IMAGEN_NOTICIA_2', 'IMAGEN_NOTICIA_3', 'IMAGEN_NOTICIA_4',
            'GALERIA_ARCHIVO_1', 'GALERIA_ARCHIVO_2', 'GALERIA_ARCHIVO_3',
            'LOGO_ESCUELA_URL', 'LOGO_ISOTIPO_URL', 'LOGOS_OTROS_URL'
        );
        if (in_array($clave, $permitidas, true)) {
            $valor = isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
            eliminar_archivo_contenido($clave, $valor);
            $CONTENIDO[$clave] = '';
            $repository->write('config_textos', $CONTENIDO);
            $msg = 'Archivo eliminado correctamente.';
        } else {
            $msg = 'Solicitud no válida.';
            $msgError = true;
        }
    }
}

// Guardar todos los cambios
if (isset($_POST['guardar_textos'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        // 1) Procesar archivos subidos (fotos / video / archivos)
        $imagenes = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        $videos = array('mp4', 'webm', 'ogg');

        $subidas = array(
            // campo del formulario      => clave de contenido, extensiones, tamaño máx, carpeta
            'file_hero_imagen'        => array('HERO_IMAGEN_URL', $imagenes, 10 * 1024 * 1024, 'uploads'),
            'file_hero_video'         => array('HERO_VIDEO_URL', $videos, 100 * 1024 * 1024, 'uploads'),
            'file_lider_img'          => array('NOTICIA_LIDER_IMG', $imagenes, 10 * 1024 * 1024, 'uploads'),
            'file_img_noticia_2'      => array('IMAGEN_NOTICIA_2', $imagenes, 10 * 1024 * 1024, 'uploads'),
            'file_img_noticia_3'      => array('IMAGEN_NOTICIA_3', $imagenes, 10 * 1024 * 1024, 'uploads'),
            'file_img_noticia_4'      => array('IMAGEN_NOTICIA_4', $imagenes, 10 * 1024 * 1024, 'uploads'),
            'file_galeria_1'          => array('GALERIA_ARCHIVO_1', $imagenes, 10 * 1024 * 1024, 'galeria'),
            'file_galeria_2'          => array('GALERIA_ARCHIVO_2', $imagenes, 10 * 1024 * 1024, 'galeria'),
            'file_galeria_3'          => array('GALERIA_ARCHIVO_3', $imagenes, 10 * 1024 * 1024, 'galeria'),
            'file_logo_escuela'       => array('LOGO_ESCUELA_URL', $imagenes, 5 * 1024 * 1024, 'uploads'),
            'file_logo_isotipo'       => array('LOGO_ISOTIPO_URL', $imagenes, 5 * 1024 * 1024, 'uploads'),
            'file_logos_otros'        => array('LOGOS_OTROS_URL', $imagenes, 5 * 1024 * 1024, 'uploads')
        );

        foreach ($subidas as $campo => $config) {
            list($clave, $extensiones, $maxBytes, $subcarpeta) = $config;
            list($ok, $resultado) = guardar_subida($campo, $extensiones, $maxBytes, $subcarpeta);
            if (!$ok && is_string($resultado) && $resultado !== '') {
                $msg = $resultado;
                $msgError = true;
            } elseif ($ok && $resultado !== '') {
                // Borrar el archivo anterior para no dejar basura
                if (isset($CONTENIDO[$clave])) {
                    eliminar_archivo_contenido($clave, $CONTENIDO[$clave]);
                }
                $CONTENIDO[$clave] = ($subcarpeta === 'uploads')
                    ? 'data/uploads/' . $resultado
                    : $resultado;
            }
        }

        // 2) Textos (todos los campos ph_*)
        foreach ($_POST as $clave => $valor) {
            if (substr($clave, 0, 3) === 'ph_') {
                $CONTENIDO[substr($clave, 3)] = is_array($valor) ? '' : $valor;
            }
        }

        // 3) Carreras y trimestres
        if (isset($_POST['carreras_texto'])) {
            $lineas = explode("\n", $_POST['carreras_texto']);
            $limpias = array();
            foreach ($lineas as $l) {
                $limpias[] = trim(str_replace("\r", "", $l));
            }
            $CARRERAS = array_values(array_filter($limpias, 'strlen'));
        }
        if (isset($_POST['trimestres_texto'])) {
            $lineas = explode("\n", $_POST['trimestres_texto']);
            $limpias = array();
            foreach ($lineas as $l) {
                $limpias[] = trim(str_replace("\r", "", $l));
            }
            $TRIMESTRES = array_values(array_filter($limpias, 'strlen'));
        }

        // 4) Guardar usando el repositorio (JSON o BD)
        $repository->write('config_textos', $CONTENIDO);
        $repository->write('config_carreras', $CARRERAS);
        $repository->write('config_trimestres', $TRIMESTRES);
        if ($msg === '') {
            $msg = 'Cambios guardados.';
        }
    }
}

// Devuelve la URL de vista previa de una imagen del contenido (admin)
function vista_previa($clave, $valor) {
    if ($valor === '' || strpos($valor, '{{') !== false) {
        return '';
    }
    if (strpos($clave, 'GALERIA_ARCHIVO_') === 0) {
        $ruta = dirname(__FILE__) . '/../data/galeria/' . basename($valor);
        if (file_exists($ruta)) {
            return '../data/galeria/' . rawurlencode(basename($valor));
        }
        return '';
    }
    if (strpos($valor, 'data/uploads/') === 0 || strpos($valor, 'data/libros/') === 0) {
        $ruta = dirname(__FILE__) . '/../' . $valor;
        if (file_exists($ruta)) {
            return '../' . $valor;
        }
    }
    return '';
}

function valor_contenido($clave) {
    global $CONTENIDO;
    return isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Textos y Contenidos - Panel Docente</title>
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
                <li><a href="textos.php" class="activo">Textos y Contenidos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="biblioteca.php">Biblioteca</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliografía</a></li>
                <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Textos, Carreras y Noticias</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>
            <p class="nota">Rellene los campos con el contenido real de la facultad. Las imágenes, videos y archivos se suben directamente (ya no se usan URLs). Los valores guardan en /data/ y se muestran en la landing al recargar la página.</p>

            <form method="post" action="textos.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Identidad Institucional</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Nombre Institución</label><input type="text" name="ph_NOMBRE_INSTITUCION" value="<?php echo h(valor_contenido('NOMBRE_INSTITUCION')); ?>"></div>
                        <div class="campo"><label>Año Fundación</label><input type="text" name="ph_ANO_FUNDACION" value="<?php echo h(valor_contenido('ANO_FUNDACION')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Sigla / Emblema</label><input type="text" name="ph_SIGLA_O_EMBLEMA" value="<?php echo h(valor_contenido('SIGLA_O_EMBLEMA')); ?>"></div>
                        <div class="campo"><label>Lema Facultad</label><input type="text" name="ph_LEMA_FACULTAD" value="<?php echo h(valor_contenido('LEMA_FACULTAD')); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Escena Hero</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Imagen del Hero (foto)</label>
                            <input type="file" name="file_hero_imagen" accept="image/*">
                            <p class="nota">JPG, PNG, GIF o WEBP. Se usa como poster del video si subes uno.</p>
                            <?php $vp = vista_previa('HERO_IMAGEN_URL', valor_contenido('HERO_IMAGEN_URL')); if ($vp !== ''): ?>
                                <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                                <button type="submit" name="borrar_imagen" value="HERO_IMAGEN_URL" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar imagen</button>
                            <?php endif; ?>
                        </div>
                        <div class="campo">
                            <label>Video del Hero (video)</label>
                            <input type="file" name="file_hero_video" accept="video/mp4,video/webm,video/ogg">
                            <p class="nota">MP4, WEBM u OGG (máx. 100 MB según configuración del servidor). Si subes video, reemplaza la imagen en el landing.</p>
                            <?php $vh = valor_contenido('HERO_VIDEO_URL'); if ($vh !== '' && strpos($vh, '{{') === false): ?>
                                <p><strong>Video actual:</strong> <?php echo h(basename($vh)); ?></p>
                                <button type="submit" name="borrar_imagen" value="HERO_VIDEO_URL" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar video</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="campo"><label>Título Facultad</label><input type="text" name="ph_TITULO_FACULTAD" value="<?php echo h(valor_contenido('TITULO_FACULTAD')); ?>"></div>
                    <div class="campo"><label>Subtítulo Hero</label><input type="text" name="ph_SUBTITULO_HERO" value="<?php echo h(valor_contenido('SUBTITULO_HERO')); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Grilla 2x2 - Pilares</h3>
                    <div class="campo"><label>Etiqueta Descubrir</label><input type="text" name="ph_ETIQUETA_DESCUBRIR" value="<?php echo h(valor_contenido('ETIQUETA_DESCUBRIR')); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Pilar 1</label><input type="text" name="ph_PILAR_1" value="<?php echo h(valor_contenido('PILAR_1')); ?>"></div>
                        <div class="campo"><label>Pilar 2</label><input type="text" name="ph_PILAR_2" value="<?php echo h(valor_contenido('PILAR_2')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Pilar 3</label><input type="text" name="ph_PILAR_3" value="<?php echo h(valor_contenido('PILAR_3')); ?>"></div>
                        <div class="campo"><label>Pilar 4</label><input type="text" name="ph_PILAR_4" value="<?php echo h(valor_contenido('PILAR_4')); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Misión, Visión y Valores</h3>
                    <p class="nota">Se muestran en tres cuadros horizontales entre el hero y la sección de Departamentos. Un párrafo por cada uno.</p>
                    <div class="campo"><label>Misión</label><textarea name="ph_MISION_TEXTO" rows="3"><?php echo h(valor_contenido('MISION_TEXTO')); ?></textarea></div>
                    <div class="campo"><label>Visión</label><textarea name="ph_VISION_TEXTO" rows="3"><?php echo h(valor_contenido('VISION_TEXTO')); ?></textarea></div>
                    <div class="campo"><label>Valores</label><textarea name="ph_VALORES_TEXTO" rows="3"><?php echo h(valor_contenido('VALORES_TEXTO')); ?></textarea></div>
                </div>

                <div class="grupo">
                    <h3>Noticias y Novedades</h3>

                    <h4 style="color:var(--azul-profundo);margin:0 0 10px;">Noticia Líder</h4>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título</label><input type="text" name="ph_NOTICIA_LIDER_TITULO" value="<?php echo h(valor_contenido('NOTICIA_LIDER_TITULO')); ?>"></div>
                        <div class="campo"><label>Fecha</label><input type="text" name="ph_NOTICIA_LIDER_FECHA" value="<?php echo h(valor_contenido('NOTICIA_LIDER_FECHA')); ?>"></div>
                    </div>
                    <div class="campo"><label>Resumen</label><input type="text" name="ph_NOTICIA_LIDER_RESUMEN" value="<?php echo h(valor_contenido('NOTICIA_LIDER_RESUMEN')); ?>"></div>
                    <div class="campo">
                        <label>Imagen de la Noticia Líder</label>
                        <input type="file" name="file_lider_img" accept="image/*">
                        <?php $vp = vista_previa('NOTICIA_LIDER_IMG', valor_contenido('NOTICIA_LIDER_IMG')); if ($vp !== ''): ?>
                            <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                            <button type="submit" name="borrar_imagen" value="NOTICIA_LIDER_IMG" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar imagen</button>
                        <?php endif; ?>
                    </div>

                    <?php for ($n = 2; $n <= 4; $n++): ?>
                    <hr style="border:none;border-top:1px solid #e1e5ea;margin:24px 0;">
                    <h4 style="color:var(--azul-profundo);margin:0 0 10px;">Noticia <?php echo $n; ?></h4>
                    <div class="campos-dobles">
                        <div class="campo"><label>Categoría</label><input type="text" name="ph_CATEGORIA_NOTICIA_<?php echo $n; ?>" value="<?php echo h(valor_contenido('CATEGORIA_NOTICIA_' . $n)); ?>"></div>
                        <div class="campo"><label>Título</label><input type="text" name="ph_TITULO_NOTICIA_<?php echo $n; ?>" value="<?php echo h(valor_contenido('TITULO_NOTICIA_' . $n)); ?>"></div>
                    </div>
                    <div class="campo"><label>Fecha</label><input type="text" name="ph_FECHA_NOTICIA_<?php echo $n; ?>" value="<?php echo h(valor_contenido('FECHA_NOTICIA_' . $n)); ?>"></div>
                    <div class="campo">
                        <label>Imagen de la Noticia <?php echo $n; ?></label>
                        <input type="file" name="file_img_noticia_<?php echo $n; ?>" accept="image/*">
                        <?php $vp = vista_previa('IMAGEN_NOTICIA_' . $n, valor_contenido('IMAGEN_NOTICIA_' . $n)); if ($vp !== ''): ?>
                            <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                            <button type="submit" name="borrar_imagen" value="IMAGEN_NOTICIA_<?php echo $n; ?>" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar imagen</button>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="grupo">
                    <h3>Galería / Reseñas (fotos)</h3>
                    <p class="nota">Las fotos se muestran en la sección "Reseña" del landing. Los nombres y textos de cada reseña se editan en el módulo <a href="galeria.php">Reseñas</a>.</p>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="campo">
                        <label>Foto <?php echo $i; ?></label>
                        <input type="file" name="file_galeria_<?php echo $i; ?>" accept="image/*">
                        <?php $vp = vista_previa('GALERIA_ARCHIVO_' . $i, valor_contenido('GALERIA_ARCHIVO_' . $i)); if ($vp !== ''): ?>
                            <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                            <button type="submit" name="borrar_imagen" value="GALERIA_ARCHIVO_<?php echo $i; ?>" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar foto <?php echo $i; ?></button>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="grupo">
                    <h3>Logos</h3>
                    <p class="nota">Sube las imágenes de los logos que aparecen en el sitio. El logo de la escuela se muestra en la franja final del pie de página, a la derecha de los datos de contacto. La franja de "otros logos" se muestra en la zona superior del pie de página.</p>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Logo de la Escuela de Ingeniería (pie de página)</label>
                            <input type="file" name="file_logo_escuela" accept="image/*">
                            <p class="nota">JPG, PNG, GIF o WEBP (máx. 5 MB). Se muestra pequeño, en la franja final a la derecha.</p>
                            <?php $vp = vista_previa('LOGO_ESCUELA_URL', valor_contenido('LOGO_ESCUELA_URL')); if ($vp !== ''): ?>
                                <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                                <button type="submit" name="borrar_imagen" value="LOGO_ESCUELA_URL" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar logo de la escuela</button>
                            <?php endif; ?>
                        </div>
                        <div class="campo">
                            <label>Logo / Isotipo principal (barra superior y portada)</label>
                            <input type="file" name="file_logo_isotipo" accept="image/*">
                            <p class="nota">JPG, PNG, GIF o WEBP (máx. 5 MB). Se usa en la barra superior y en el centro de la portada.</p>
                            <?php $vp = vista_previa('LOGO_ISOTIPO_URL', valor_contenido('LOGO_ISOTIPO_URL')); if ($vp !== ''): ?>
                                <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                                <button type="submit" name="borrar_imagen" value="LOGO_ISOTIPO_URL" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar isotipo</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="campo">
                        <label>Imagen de los demás logos (franja del pie de página)</label>
                        <input type="file" name="file_logos_otros" accept="image/*">
                        <p class="nota">Opcional. Una sola imagen (JPG, PNG, GIF o WEBP, máx. 5 MB) con el conjunto de otros logos de la institución. Se muestra en la zona superior del pie de página.</p>
                        <?php $vp = vista_previa('LOGOS_OTROS_URL', valor_contenido('LOGOS_OTROS_URL')); if ($vp !== ''): ?>
                            <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:320px;border-radius:8px;border:1px solid #ddd;"></p>
                            <button type="submit" name="borrar_imagen" value="LOGOS_OTROS_URL" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar franja de logos</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Entorno y Footer</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Titular Entorno</label><input type="text" name="ph_TITULAR_ENTORNO" value="<?php echo h(valor_contenido('TITULAR_ENTORNO')); ?>"></div>
                        <div class="campo"><label>CTA Entorno</label><input type="text" name="ph_CTA_ENTORNO" value="<?php echo h(valor_contenido('CTA_ENTORNO')); ?>"></div>
                    </div>
                    <div class="campo"><label>Texto Entorno</label><input type="text" name="ph_TEXTO_ENTORNO" value="<?php echo h(valor_contenido('TEXTO_ENTORNO')); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Dirección</label><input type="text" name="ph_DIRECCION" value="<?php echo h(valor_contenido('DIRECCION')); ?>"></div>
                        <div class="campo"><label>Teléfono</label><input type="text" name="ph_TELEFONO" value="<?php echo h(valor_contenido('TELEFONO')); ?>"></div>
                    </div>
                    <div class="campo"><label>Copyright</label><input type="text" name="ph_COPYRIGHT" value="<?php echo h(valor_contenido('COPYRIGHT')); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Institucional 1</label><input type="text" name="ph_ENLACE_INST_1" value="<?php echo h(valor_contenido('ENLACE_INST_1')); ?>"></div>
                        <div class="campo"><label>Enlace Institucional 2</label><input type="text" name="ph_ENLACE_INST_2" value="<?php echo h(valor_contenido('ENLACE_INST_2')); ?>"></div>
                    </div>
                    <div class="campo"><label>Enlace Institucional 3</label><input type="text" name="ph_ENLACE_INST_3" value="<?php echo h(valor_contenido('ENLACE_INST_3')); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Legal 1</label><input type="text" name="ph_ENLACE_LEGAL_1" value="<?php echo h(valor_contenido('ENLACE_LEGAL_1')); ?>"></div>
                        <div class="campo"><label>Enlace Legal 2</label><input type="text" name="ph_ENLACE_LEGAL_2" value="<?php echo h(valor_contenido('ENLACE_LEGAL_2')); ?>"></div>
                    </div>
                    <div class="campo"><label>Enlace Legal 3</label><input type="text" name="ph_ENLACE_LEGAL_3" value="<?php echo h(valor_contenido('ENLACE_LEGAL_3')); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Ficha de Carrera</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título Catálogo</label><input type="text" name="ph_TITULO_CATALOGO" value="<?php echo h(valor_contenido('TITULO_CATALOGO')); ?>"></div>
                        <div class="campo"><label>Título Otorgado</label><input type="text" name="ph_TITULO_OTORGADO" value="<?php echo h(valor_contenido('TITULO_OTORGADO')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Código Oficial</label><input type="text" name="ph_CODIGO_OFICIAL" value="<?php echo h(valor_contenido('CODIGO_OFICIAL')); ?>"></div>
                        <div class="campo"><label>Duración (trimestres)</label><input type="text" name="ph_DURACION_TRIMESTRES" value="<?php echo h(valor_contenido('DURACION_TRIMESTRES')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Modalidad</label><input type="text" name="ph_MODALIDAD" value="<?php echo h(valor_contenido('MODALIDAD')); ?>"></div>
                        <div class="campo"><label>Créditos</label><input type="text" name="ph_CREDITOS" value="<?php echo h(valor_contenido('CREDITOS')); ?>"></div>
                    </div>
                    <div class="campo"><label>Plan de Estudios</label><input type="text" name="ph_PLAN_ESTUDIOS" value="<?php echo h(valor_contenido('PLAN_ESTUDIOS')); ?>"></div>
                    <div class="campo"><label>Requisitos</label><input type="text" name="ph_REQUISITOS" value="<?php echo h(valor_contenido('REQUISITOS')); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Carreras y Trimestres (uno por línea)</h3>
                    <div class="campo"><label>Carreras</label><textarea name="carreras_texto"><?php echo isset($CARRERAS) && is_array($CARRERAS) ? h(implode("\n", $CARRERAS)) : ''; ?></textarea></div>
                    <div class="campo"><label>Trimestres activos</label><textarea name="trimestres_texto"><?php echo isset($TRIMESTRES) && is_array($TRIMESTRES) ? h(implode("\n", $TRIMESTRES)) : ''; ?></textarea></div>
                </div>

                <button type="submit" name="guardar_textos" class="btn-guardar">Guardar todos los cambios</button>
            </form>
        </main>
    </div>
</body>
</html>
