<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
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
$gaDatos = $repository->read('config_Google_Analytics_ID');
$gaId = is_array($gaDatos) ? (isset($gaDatos['GOOGLE_ANALYTICS_ID']) ? $gaDatos['GOOGLE_ANALYTICS_ID'] : (isset($gaDatos[0]) ? $gaDatos[0] : '')) : '';
$gtmDatos = $repository->read('config_Google_Tag_Manager_ID');
$gtmId = is_array($gtmDatos) ? (isset($gtmDatos['GOOGLE_TAG_MANAGER_ID']) ? $gtmDatos['GOOGLE_TAG_MANAGER_ID'] : (isset($gtmDatos[0]) ? $gtmDatos[0] : '')) : '';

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
    // Subida validada a travs de Storage (Supabase / Blob / disco local)
    $subida = subir_archivo_admin($_FILES[$campo], $subcarpeta, $extensiones, $maxBytes);
    if (!$subida['ok']) {
        return array(false, $subida['error']);
    }
    return array(true, $subida['url']);
}

/**
 * Elimina el archivo fsico de una clave de contenido (remoto o local).
 */
function eliminar_archivo_contenido($clave, $valor) {
    if ($valor === '' || strpos($valor, '{{') !== false) {
        return;
    }
    $subdir = (strpos($clave, 'GALERIA_ARCHIVO_') === 0 || $clave === 'TALENTO_IMAGEN') ? 'galeria' : 'uploads';
    borrar_archivo_admin($valor, $subdir);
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
            'LOGO_ESCUELA_URL', 'LOGO_ISOTIPO_URL', 'LOGOS_OTROS_URL',
            'TALENTO_IMAGEN'
        );
        if (in_array($clave, $permitidas, true)) {
            $valor = isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
            eliminar_archivo_contenido($clave, $valor);
            $CONTENIDO[$clave] = '';
            $repository->write('config_textos', $CONTENIDO);
            admin_overrides_guardar_cambios($CONTENIDO);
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
            'file_talento_imagen'     => array('TALENTO_IMAGEN', $imagenes, 10 * 1024 * 1024, 'galeria'),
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
                // $resultado ya es la URL final (remota o data/... local)
                $CONTENIDO[$clave] = $resultado;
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
        admin_overrides_guardar_cambios($CONTENIDO);
        $repository->write('config_carreras', $CARRERAS);
        $repository->write('config_trimestres', $TRIMESTRES);
        $gaId = isset($_POST['ga_id']) ? trim($_POST['ga_id']) : '';
        $gtmId = isset($_POST['gtm_id']) ? trim($_POST['gtm_id']) : '';
        $repository->write('config_Google_Analytics_ID', array($gaId));
        $repository->write('config_Google_Tag_Manager_ID', array($gtmId));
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
    $subdir = (strpos($clave, 'GALERIA_ARCHIVO_') === 0 || $clave === 'TALENTO_IMAGEN') ? 'galeria' : 'uploads';
    $url = archivo_url($valor, $subdir);
    if ($url === '') {
        return '';
    }
    // Las rutas locales se sirven desde la raíz del sitio (/data/...)
    return (strpos($url, 'data/') === 0) ? ('../' . $url) : $url;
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
            <?php include 'sidebar.php'; ?>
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
                    <h3>Botones de Acción (CTA)</h3>
                    <p class="nota">Textos y destinos de los botones principales del encabezado y del tablón de noticias.</p>
                    <div class="campos-dobles">
                        <div class="campo"><label>CTA Inscripción</label><input type="text" name="ph_CTA_INSCRIPCION" value="<?php echo h(valor_contenido('CTA_INSCRIPCION')); ?>"></div>
                        <div class="campo"><label>CTA Contacto o Visita</label><input type="text" name="ph_CTA_CONTACTO_O_VISITA" value="<?php echo h(valor_contenido('CTA_CONTACTO_O_VISITA')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>CTA Ver Programas</label><input type="text" name="ph_CTA_VER_PROGRAMAS" value="<?php echo h(valor_contenido('CTA_VER_PROGRAMAS')); ?>"></div>
                        <div class="campo"><label>CTA Más Noticias</label><input type="text" name="ph_CTA_MAS_NOTICIAS" value="<?php echo h(valor_contenido('CTA_MAS_NOTICIAS')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>URL Botón Consultar Pénsum</label><input type="text" name="ph_CTA_PENSUM_URL" value="<?php echo h(valor_contenido('CTA_PENSUM_URL')); ?>" placeholder="index.php?tab=catalogo#programas"></div>
                        <div class="campo"><label>URL Botón Trámites y Solicitudes</label><input type="text" name="ph_CTA_TRAMITES_URL" value="<?php echo h(valor_contenido('CTA_TRAMITES_URL')); ?>" placeholder="comisiones-tramites.php"></div>
                    </div>
                    <div class="campo"><label>URL Botón Ver todas las noticias</label><input type="text" name="ph_CTA_MAS_NOTICIAS_URL" value="<?php echo h(valor_contenido('CTA_MAS_NOTICIAS_URL')); ?>" placeholder="noticias.php"></div>
                </div>

                <div class="grupo">
                    <h3>Proyección y Talento Estudiantil</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título</label><input type="text" name="ph_TALENTO_TITULO" value="<?php echo h(valor_contenido('TALENTO_TITULO')); ?>"></div>
                        <div class="campo"><label>Texto del botón</label><input type="text" name="ph_TALENTO_BOTON" value="<?php echo h(valor_contenido('TALENTO_BOTON')); ?>"></div>
                    </div>
                    <div class="campo"><label>Texto descriptivo</label><textarea name="ph_TALENTO_TEXTO" rows="3"><?php echo h(valor_contenido('TALENTO_TEXTO')); ?></textarea></div>
                    <div class="campo"><label>Enlace del botón</label><input type="text" name="ph_TALENTO_ENLACE" value="<?php echo h(valor_contenido('TALENTO_ENLACE')); ?>" placeholder="vida-estudiantil.php"></div>
                    <div class="campo">
                        <label>Fotografía del talento estudiantil</label>
                        <input type="file" name="file_talento_imagen" accept="image/*">
                        <?php $vp = vista_previa('TALENTO_IMAGEN', valor_contenido('TALENTO_IMAGEN')); if ($vp !== ''): ?>
                            <p><img src="<?php echo h($vp); ?>" alt="" style="max-width:220px;border-radius:8px;border:1px solid #ddd;"></p>
                            <button type="submit" name="borrar_imagen" value="TALENTO_IMAGEN" formnovalidate class="btn-modal btn-modal-peligro" style="padding:8px 16px;font-size:0.85rem;">Eliminar fotografía</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Accesos Directos y Etiqueta Descubrir</h3>
                    <div class="campo"><label>Etiqueta Descubrir</label><input type="text" name="ph_ETIQUETA_DESCUBRIR" value="<?php echo h(valor_contenido('ETIQUETA_DESCUBRIR')); ?>"></div>
                    <p class="nota">Los destinos de las 6 tarjetas de Accesos Directos se configuran en <a href="servicios-academicos.php">Servicios académicos (PDFs)</a> y los botones de arriba.</p>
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
                    <p class="nota">Las noticias del tablón (líder y secundarias) se gestionan individualmente en <a href="noticias.php">Gestionar Noticias</a>: título, categoría, fecha, resumen, imagen, enlace, destacada, orden y visibilidad.</p>
                </div>

                <div class="grupo">
                    <h3>Galería / Reseñas (fotos)</h3>
                    <p class="nota">Las fotos, nombres y reseñas se editan en un solo lugar: <a href="galeria.php">Reseñas</a>.</p>
                </div>

                <div class="grupo">
                    <h3>Buscador, Biblioteca y Solicitudes</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título de Áreas</label><input type="text" name="ph_TITULO_AREAS" value="<?php echo h(valor_contenido('TITULO_AREAS')); ?>"></div>
                        <div class="campo"><label>Áreas de búsqueda (separadas por | )</label><input type="text" name="ph_AREAS_LISTA" value="<?php echo h(valor_contenido('AREAS_LISTA')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título Biblioteca</label><input type="text" name="ph_BIBLIOTECA_TITULO" value="<?php echo h(valor_contenido('BIBLIOTECA_TITULO')); ?>"></div>
                        <div class="campo"><label>Nota Biblioteca</label><input type="text" name="ph_BIBLIOTECA_NOTA" value="<?php echo h(valor_contenido('BIBLIOTECA_NOTA')); ?>"></div>
                    </div>
                    <div class="campo"><label>Prefijo de número de solicitud</label><input type="text" name="ph_NUMERO_SOLICITUD_PREFIJO" value="<?php echo h(valor_contenido('NUMERO_SOLICITUD_PREFIJO')); ?>" placeholder="SOL-"></div>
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
                    <h4 style="color:var(--azul-profundo);margin:16px 0 10px;">Enlaces Institucionales (texto y URL)</h4>
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Institucional <?php echo $i; ?> (texto)</label><input type="text" name="ph_ENLACE_INST_<?php echo $i; ?>" value="<?php echo h(valor_contenido('ENLACE_INST_' . $i)); ?>"></div>
                        <div class="campo"><label>Enlace Institucional <?php echo $i; ?> (URL)</label><input type="text" name="ph_ENLACE_INST_<?php echo $i; ?>_URL" value="<?php echo h(valor_contenido('ENLACE_INST_' . $i . '_URL')); ?>"></div>
                    </div>
                    <?php endfor; ?>
                    <h4 style="color:var(--azul-profundo);margin:16px 0 10px;">Enlaces Legales (texto y URL)</h4>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Legal <?php echo $i; ?> (texto)</label><input type="text" name="ph_ENLACE_LEGAL_<?php echo $i; ?>" value="<?php echo h(valor_contenido('ENLACE_LEGAL_' . $i)); ?>"></div>
                        <div class="campo"><label>Enlace Legal <?php echo $i; ?> (URL)</label><input type="text" name="ph_ENLACE_LEGAL_<?php echo $i; ?>_URL" value="<?php echo h(valor_contenido('ENLACE_LEGAL_' . $i . '_URL')); ?>"></div>
                    </div>
                    <?php endfor; ?>
                    <h4 style="color:var(--azul-profundo);margin:16px 0 10px;">Redes Sociales (nombres)</h4>
                    <div class="campos-dobles">
                        <div class="campo"><label>Red 1</label><input type="text" name="ph_REDES_1" value="<?php echo h(valor_contenido('REDES_1')); ?>"></div>
                        <div class="campo"><label>Red 2</label><input type="text" name="ph_REDES_2" value="<?php echo h(valor_contenido('REDES_2')); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Red 3</label><input type="text" name="ph_REDES_3" value="<?php echo h(valor_contenido('REDES_3')); ?>"></div>
                        <div class="campo"><label>Red 4</label><input type="text" name="ph_REDES_4" value="<?php echo h(valor_contenido('REDES_4')); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Analítica (opcional)</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Google Analytics ID</label><input type="text" name="ga_id" value="<?php echo h(isset($gaId) ? $gaId : ''); ?>" placeholder="G-XXXXXXXXXX"></div>
                        <div class="campo"><label>Google Tag Manager ID</label><input type="text" name="gtm_id" value="<?php echo h(isset($gtmId) ? $gtmId : ''); ?>" placeholder="GTM-XXXXXXX"></div>
                    </div>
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
