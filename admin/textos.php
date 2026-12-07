<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
requiereAdmin();

global $CONTENIDO, $CARRERAS, $TRIMESTRES;

$msg = '';

// Cargar valores guardados si existen (para editar)
if (file_exists(DATA_DIR . 'config_textos.json')) {
    $guardado = json_decode(@file_get_contents(DATA_DIR . 'config_textos.json'), true);
    if (is_array($guardado)) {
        $CONTENIDO = array_merge($CONTENIDO, $guardado);
    }
}
if (file_exists(DATA_DIR . 'config_carreras.json')) {
    $c = json_decode(@file_get_contents(DATA_DIR . 'config_carreras.json'), true);
    if (is_array($c)) { $CARRERAS = array_values(array_filter($c)); }
}
if (file_exists(DATA_DIR . 'config_trimestres.json')) {
    $t = json_decode(@file_get_contents(DATA_DIR . 'config_trimestres.json'), true);
    if (is_array($t)) { $TRIMESTRES = array_values(array_filter($t)); }
}

// Guardar
if (isset($_POST['guardar_textos'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
    foreach ($_POST as $clave => $valor) {
        if (substr($clave, 0, 3) === 'ph_') {
            $CONTENIDO[substr($clave, 3)] = $valor;
        }
    }
    if (isset($_POST['carreras_texto'])) {
        $lineas = explode("\n", $_POST['carreras_texto']);
        $limpias = array();
        foreach ($lineas as $l) {
            $limpias[] = trim(str_replace("\r", "", $l));
        }
        $CARRERAS = array_filter($limpias);
    }
    if (isset($_POST['trimestres_texto'])) {
        $lineas = explode("\n", $_POST['trimestres_texto']);
        $limpias = array();
        foreach ($lineas as $l) {
            $limpias[] = trim(str_replace("\r", "", $l));
        }
        $TRIMESTRES = array_filter($limpias);
    }
    $faq = array();
    if (isset($_POST['faq_pregunta']) && is_array($_POST['faq_pregunta'])) {
        foreach ($_POST['faq_pregunta'] as $i => $p) {
            $r = isset($_POST['faq_respuesta'][$i]) ? $_POST['faq_respuesta'][$i] : '';
            if ($p !== '' || $r !== '') {
                $faq[] = array('pregunta' => $p, 'respuesta' => $r);
            }
        }
    }
    $CONTENIDO['FAQ_ITEMS'] = $faq;

    Storage::write('config_textos', $CONTENIDO);
    Storage::write('config_carreras', $CARRERAS);
    Storage::write('config_trimestres', $TRIMESTRES);
    $msg = 'Cambios guardados.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Textos y Contenidos - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Menú</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="textos.php" class="activo">Textos y Contenidos</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Textos Generales, Carreras, Noticias y FAQs</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>
            <p class="nota">Rellene los campos con el contenido real de la facultad. Los valores guardan en /data/ y se muestran en la landing al recargar la página.</p>

            <form method="post" action="textos.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Identidad Institucional</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Nombre Institución</label><input type="text" name="ph_NOMBRE_INSTITUCION" value="<?php echo h(isset($CONTENIDO['NOMBRE_INSTITUCION']) ? $CONTENIDO['NOMBRE_INSTITUCION'] : ''); ?>"></div>
                        <div class="campo"><label>Año Fundación</label><input type="text" name="ph_ANO_FUNDACION" value="<?php echo h(isset($CONTENIDO['ANO_FUNDACION']) ? $CONTENIDO['ANO_FUNDACION'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Sigla / Emblema</label><input type="text" name="ph_SIGLA_O_EMBLEMA" value="<?php echo h(isset($CONTENIDO['SIGLA_O_EMBLEMA']) ? $CONTENIDO['SIGLA_O_EMBLEMA'] : ''); ?>"></div>
                        <div class="campo"><label>Lema Facultad</label><input type="text" name="ph_LEMA_FACULTAD" value="<?php echo h(isset($CONTENIDO['LEMA_FACULTAD']) ? $CONTENIDO['LEMA_FACULTAD'] : ''); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Escena Hero</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Video URL</label><input type="text" name="ph_HERO_VIDEO_URL" value="<?php echo h(isset($CONTENIDO['HERO_VIDEO_URL']) ? $CONTENIDO['HERO_VIDEO_URL'] : ''); ?>"></div>
                        <div class="campo"><label>Poster URL</label><input type="text" name="ph_HERO_POSTER_URL" value="<?php echo h(isset($CONTENIDO['HERO_POSTER_URL']) ? $CONTENIDO['HERO_POSTER_URL'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Título Facultad</label><input type="text" name="ph_TITULO_FACULTAD" value="<?php echo h(isset($CONTENIDO['TITULO_FACULTAD']) ? $CONTENIDO['TITULO_FACULTAD'] : ''); ?>"></div>
                    <div class="campo"><label>Subtítulo Hero</label><input type="text" name="ph_SUBTITULO_HERO" value="<?php echo h(isset($CONTENIDO['SUBTITULO_HERO']) ? $CONTENIDO['SUBTITULO_HERO'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>CTA y Manifiesto</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>CTA Inscripción</label><input type="text" name="ph_CTA_INSCRIPCION" value="<?php echo h(isset($CONTENIDO['CTA_INSCRIPCION']) ? $CONTENIDO['CTA_INSCRIPCION'] : ''); ?>"></div>
                        <div class="campo"><label>CTA Contacto / Visita</label><input type="text" name="ph_CTA_CONTACTO_O_VISITA" value="<?php echo h(isset($CONTENIDO['CTA_CONTACTO_O_VISITA']) ? $CONTENIDO['CTA_CONTACTO_O_VISITA'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>CTA Ver Programas</label><input type="text" name="ph_CTA_VER_PROGRAMAS" value="<?php echo h(isset($CONTENIDO['CTA_VER_PROGRAMAS']) ? $CONTENIDO['CTA_VER_PROGRAMAS'] : ''); ?>"></div>
                        <div class="campo"><label>Manifiesto Línea 1</label><input type="text" name="ph_MANIFIESTO_LINEA_1" value="<?php echo h(isset($CONTENIDO['MANIFIESTO_LINEA_1']) ? $CONTENIDO['MANIFIESTO_LINEA_1'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Manifiesto Línea 2</label><input type="text" name="ph_MANIFIESTO_LINEA_2" value="<?php echo h(isset($CONTENIDO['MANIFIESTO_LINEA_2']) ? $CONTENIDO['MANIFIESTO_LINEA_2'] : ''); ?>"></div>
                        <div class="campo"><label>Manifiesto Texto</label><input type="text" name="ph_MANIFIESTO_TEXTO" value="<?php echo h(isset($CONTENIDO['MANIFIESTO_TEXTO']) ? $CONTENIDO['MANIFIESTO_TEXTO'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Manifiesto CTA</label><input type="text" name="ph_MANIFIESTO_CTA" value="<?php echo h(isset($CONTENIDO['MANIFIESTO_CTA']) ? $CONTENIDO['MANIFIESTO_CTA'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Grilla 2x2 - Pilares</h3>
                    <div class="campo"><label>Etiqueta Descubrir</label><input type="text" name="ph_ETIQUETA_DESCUBRIR" value="<?php echo h(isset($CONTENIDO['ETIQUETA_DESCUBRIR']) ? $CONTENIDO['ETIQUETA_DESCUBRIR'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Pilar 1</label><input type="text" name="ph_PILAR_1" value="<?php echo h(isset($CONTENIDO['PILAR_1']) ? $CONTENIDO['PILAR_1'] : ''); ?>"></div>
                        <div class="campo"><label>Pilar 2</label><input type="text" name="ph_PILAR_2" value="<?php echo h(isset($CONTENIDO['PILAR_2']) ? $CONTENIDO['PILAR_2'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Pilar 3</label><input type="text" name="ph_PILAR_3" value="<?php echo h(isset($CONTENIDO['PILAR_3']) ? $CONTENIDO['PILAR_3'] : ''); ?>"></div>
                        <div class="campo"><label>Pilar 4</label><input type="text" name="ph_PILAR_4" value="<?php echo h(isset($CONTENIDO['PILAR_4']) ? $CONTENIDO['PILAR_4'] : ''); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Noticias y Novedades</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Noticia Líder Título</label><input type="text" name="ph_NOTICIA_LIDER_TITULO" value="<?php echo h(isset($CONTENIDO['NOTICIA_LIDER_TITULO']) ? $CONTENIDO['NOTICIA_LIDER_TITULO'] : ''); ?>"></div>
                        <div class="campo"><label>Noticia Líder Fecha</label><input type="text" name="ph_NOTICIA_LIDER_FECHA" value="<?php echo h(isset($CONTENIDO['NOTICIA_LIDER_FECHA']) ? $CONTENIDO['NOTICIA_LIDER_FECHA'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Noticia Líder Resumen</label><input type="text" name="ph_NOTICIA_LIDER_RESUMEN" value="<?php echo h(isset($CONTENIDO['NOTICIA_LIDER_RESUMEN']) ? $CONTENIDO['NOTICIA_LIDER_RESUMEN'] : ''); ?>"></div>
                    <div class="campo"><label>Noticia Líder Imagen</label><input type="text" name="ph_NOTICIA_LIDER_IMG" value="<?php echo h(isset($CONTENIDO['NOTICIA_LIDER_IMG']) ? $CONTENIDO['NOTICIA_LIDER_IMG'] : ''); ?>"></div>
                    <div class="campo"><label>CTA Más Noticias</label><input type="text" name="ph_CTA_MAS_NOTICIAS" value="<?php echo h(isset($CONTENIDO['CTA_MAS_NOTICIAS']) ? $CONTENIDO['CTA_MAS_NOTICIAS'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Noticia 2 - Categoría</label><input type="text" name="ph_CATEGORIA_NOTICIA_2" value="<?php echo h(isset($CONTENIDO['CATEGORIA_NOTICIA_2']) ? $CONTENIDO['CATEGORIA_NOTICIA_2'] : ''); ?>"></div>
                        <div class="campo"><label>Noticia 2 - Título</label><input type="text" name="ph_TITULO_NOTICIA_2" value="<?php echo h(isset($CONTENIDO['TITULO_NOTICIA_2']) ? $CONTENIDO['TITULO_NOTICIA_2'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Noticia 2 - Fecha</label><input type="text" name="ph_FECHA_NOTICIA_2" value="<?php echo h(isset($CONTENIDO['FECHA_NOTICIA_2']) ? $CONTENIDO['FECHA_NOTICIA_2'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Noticia 3 - Categoría</label><input type="text" name="ph_CATEGORIA_NOTICIA_3" value="<?php echo h(isset($CONTENIDO['CATEGORIA_NOTICIA_3']) ? $CONTENIDO['CATEGORIA_NOTICIA_3'] : ''); ?>"></div>
                        <div class="campo"><label>Noticia 3 - Título</label><input type="text" name="ph_TITULO_NOTICIA_3" value="<?php echo h(isset($CONTENIDO['TITULO_NOTICIA_3']) ? $CONTENIDO['TITULO_NOTICIA_3'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Noticia 3 - Fecha</label><input type="text" name="ph_FECHA_NOTICIA_3" value="<?php echo h(isset($CONTENIDO['FECHA_NOTICIA_3']) ? $CONTENIDO['FECHA_NOTICIA_3'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Noticia 4 - Categoría</label><input type="text" name="ph_CATEGORIA_NOTICIA_4" value="<?php echo h(isset($CONTENIDO['CATEGORIA_NOTICIA_4']) ? $CONTENIDO['CATEGORIA_NOTICIA_4'] : ''); ?>"></div>
                        <div class="campo"><label>Noticia 4 - Título</label><input type="text" name="ph_TITULO_NOTICIA_4" value="<?php echo h(isset($CONTENIDO['TITULO_NOTICIA_4']) ? $CONTENIDO['TITULO_NOTICIA_4'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Noticia 4 - Fecha</label><input type="text" name="ph_FECHA_NOTICIA_4" value="<?php echo h(isset($CONTENIDO['FECHA_NOTICIA_4']) ? $CONTENIDO['FECHA_NOTICIA_4'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Noticia 2 - Imagen</label><input type="text" name="ph_IMAGEN_NOTICIA_2" value="<?php echo h(isset($CONTENIDO['IMAGEN_NOTICIA_2']) ? $CONTENIDO['IMAGEN_NOTICIA_2'] : ''); ?>"></div>
                        <div class="campo"><label>Noticia 3 - Imagen</label><input type="text" name="ph_IMAGEN_NOTICIA_3" value="<?php echo h(isset($CONTENIDO['IMAGEN_NOTICIA_3']) ? $CONTENIDO['IMAGEN_NOTICIA_3'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Noticia 4 - Imagen</label><input type="text" name="ph_IMAGEN_NOTICIA_4" value="<?php echo h(isset($CONTENIDO['IMAGEN_NOTICIA_4']) ? $CONTENIDO['IMAGEN_NOTICIA_4'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Galería y Redes</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Galería 1</label><input type="text" name="ph_GALERIA_1" value="<?php echo h(isset($CONTENIDO['GALERIA_1']) ? $CONTENIDO['GALERIA_1'] : ''); ?>"></div>
                        <div class="campo"><label>Galería 2</label><input type="text" name="ph_GALERIA_2" value="<?php echo h(isset($CONTENIDO['GALERIA_2']) ? $CONTENIDO['GALERIA_2'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Galería 3</label><input type="text" name="ph_GALERIA_3" value="<?php echo h(isset($CONTENIDO['GALERIA_3']) ? $CONTENIDO['GALERIA_3'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Red Social 1</label><input type="text" name="ph_REDES_1" value="<?php echo h(isset($CONTENIDO['REDES_1']) ? $CONTENIDO['REDES_1'] : ''); ?>"></div>
                        <div class="campo"><label>Red Social 2</label><input type="text" name="ph_REDES_2" value="<?php echo h(isset($CONTENIDO['REDES_2']) ? $CONTENIDO['REDES_2'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Red Social 3</label><input type="text" name="ph_REDES_3" value="<?php echo h(isset($CONTENIDO['REDES_3']) ? $CONTENIDO['REDES_3'] : ''); ?>"></div>
                        <div class="campo"><label>Red Social 4</label><input type="text" name="ph_REDES_4" value="<?php echo h(isset($CONTENIDO['REDES_4']) ? $CONTENIDO['REDES_4'] : ''); ?>"></div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Perfiles y Testimonios</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Perfil Img 1</label><input type="text" name="ph_PERFIL_IMG_1" value="<?php echo h(isset($CONTENIDO['PERFIL_IMG_1']) ? $CONTENIDO['PERFIL_IMG_1'] : ''); ?>"></div>
                        <div class="campo"><label>Perfil Img 2</label><input type="text" name="ph_PERFIL_IMG_2" value="<?php echo h(isset($CONTENIDO['PERFIL_IMG_2']) ? $CONTENIDO['PERFIL_IMG_2'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Perfil Img 3</label><input type="text" name="ph_PERFIL_IMG_3" value="<?php echo h(isset($CONTENIDO['PERFIL_IMG_3']) ? $CONTENIDO['PERFIL_IMG_3'] : ''); ?>"></div>
                    <div class="campo"><label>Cita Destacada</label><input type="text" name="ph_CITA_DESTACADA" value="<?php echo h(isset($CONTENIDO['CITA_DESTACADA']) ? $CONTENIDO['CITA_DESTACADA'] : ''); ?>"></div>
                    <div class="campo"><label>Autor Cita</label><input type="text" name="ph_AUTOR_CITA" value="<?php echo h(isset($CONTENIDO['AUTOR_CITA']) ? $CONTENIDO['AUTOR_CITA'] : ''); ?>"></div>
                    <div class="campo"><label>Enlace Perfil</label><input type="text" name="ph_ENLACE_PERFIL" value="<?php echo h(isset($CONTENIDO['ENLACE_PERFIL']) ? $CONTENIDO['ENLACE_PERFIL'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Buscador y Áreas</h3>
                    <div class="campo"><label>Título Áreas</label><input type="text" name="ph_TITULO_AREAS" value="<?php echo h(isset($CONTENIDO['TITULO_AREAS']) ? $CONTENIDO['TITULO_AREAS'] : ''); ?>"></div>
                    <div class="campo"><label>Lista Áreas (separadas por |)</label><input type="text" name="ph_AREAS_LISTA" value="<?php echo h(isset($CONTENIDO['AREAS_LISTA']) ? $CONTENIDO['AREAS_LISTA'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Entorno y Footer</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Titular Entorno</label><input type="text" name="ph_TITULAR_ENTORNO" value="<?php echo h(isset($CONTENIDO['TITULAR_ENTORNO']) ? $CONTENIDO['TITULAR_ENTORNO'] : ''); ?>"></div>
                        <div class="campo"><label>CTA Entorno</label><input type="text" name="ph_CTA_ENTORNO" value="<?php echo h(isset($CONTENIDO['CTA_ENTORNO']) ? $CONTENIDO['CTA_ENTORNO'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Texto Entorno</label><input type="text" name="ph_TEXTO_ENTORNO" value="<?php echo h(isset($CONTENIDO['TEXTO_ENTORNO']) ? $CONTENIDO['TEXTO_ENTORNO'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Dirección</label><input type="text" name="ph_DIRECCION" value="<?php echo h(isset($CONTENIDO['DIRECCION']) ? $CONTENIDO['DIRECCION'] : ''); ?>"></div>
                        <div class="campo"><label>Teléfono</label><input type="text" name="ph_TELEFONO" value="<?php echo h(isset($CONTENIDO['TELEFONO']) ? $CONTENIDO['TELEFONO'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Copyright</label><input type="text" name="ph_COPYRIGHT" value="<?php echo h(isset($CONTENIDO['COPYRIGHT']) ? $CONTENIDO['COPYRIGHT'] : ''); ?>"></div>
                    <div class="campo"><label>Mensaje Confirmación Inscripción</label><input type="text" name="ph_MENSAJE_CONFIRMACION" value="<?php echo h(isset($CONTENIDO['MENSAJE_CONFIRMACION']) ? $CONTENIDO['MENSAJE_CONFIRMACION'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Institucional 1</label><input type="text" name="ph_ENLACE_INST_1" value="<?php echo h(isset($CONTENIDO['ENLACE_INST_1']) ? $CONTENIDO['ENLACE_INST_1'] : ''); ?>"></div>
                        <div class="campo"><label>Enlace Institucional 2</label><input type="text" name="ph_ENLACE_INST_2" value="<?php echo h(isset($CONTENIDO['ENLACE_INST_2']) ? $CONTENIDO['ENLACE_INST_2'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Enlace Institucional 3</label><input type="text" name="ph_ENLACE_INST_3" value="<?php echo h(isset($CONTENIDO['ENLACE_INST_3']) ? $CONTENIDO['ENLACE_INST_3'] : ''); ?>"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Enlace Legal 1</label><input type="text" name="ph_ENLACE_LEGAL_1" value="<?php echo h(isset($CONTENIDO['ENLACE_LEGAL_1']) ? $CONTENIDO['ENLACE_LEGAL_1'] : ''); ?>"></div>
                        <div class="campo"><label>Enlace Legal 2</label><input type="text" name="ph_ENLACE_LEGAL_2" value="<?php echo h(isset($CONTENIDO['ENLACE_LEGAL_2']) ? $CONTENIDO['ENLACE_LEGAL_2'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Enlace Legal 3</label><input type="text" name="ph_ENLACE_LEGAL_3" value="<?php echo h(isset($CONTENIDO['ENLACE_LEGAL_3']) ? $CONTENIDO['ENLACE_LEGAL_3'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Ficha de Carrera</h3>
                    <div class="campos-dobles">
                        <div class="campo"><label>Título Catálogo</label><input type="text" name="ph_TITULO_CATALOGO" value="<?php echo h(isset($CONTENIDO['TITULO_CATALOGO']) ? $CONTENIDO['TITULO_CATALOGO'] : ''); ?>"></div>
                        <div class="campo"><label>Título Otorgado</label><input type="text" name="ph_TITULO_OTORGADO" value="<?php echo h(isset($CONTENIDO['TITULO_OTORGADO']) ? $CONTENIDO['TITULO_OTORGADO'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Código Oficial</label><input type="text" name="ph_CODIGO_OFICIAL" value="<?php echo h(isset($CONTENIDO['CODIGO_OFICIAL']) ? $CONTENIDO['CODIGO_OFICIAL'] : ''); ?>"></div>
                        <div class="campo"><label>Duración (trimestres)</label><input type="text" name="ph_DURACION_TRIMESTRES" value="<?php echo h(isset($CONTENIDO['DURACION_TRIMESTRES']) ? $CONTENIDO['DURACION_TRIMESTRES'] : ''); ?>"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Modalidad</label><input type="text" name="ph_MODALIDAD" value="<?php echo h(isset($CONTENIDO['MODALIDAD']) ? $CONTENIDO['MODALIDAD'] : ''); ?>"></div>
                        <div class="campo"><label>Créditos</label><input type="text" name="ph_CREDITOS" value="<?php echo h(isset($CONTENIDO['CREDITOS']) ? $CONTENIDO['CREDITOS'] : ''); ?>"></div>
                    </div>
                    <div class="campo"><label>Plan de Estudios</label><input type="text" name="ph_PLAN_ESTUDIOS" value="<?php echo h(isset($CONTENIDO['PLAN_ESTUDIOS']) ? $CONTENIDO['PLAN_ESTUDIOS'] : ''); ?>"></div>
                    <div class="campo"><label>Requisitos</label><input type="text" name="ph_REQUISITOS" value="<?php echo h(isset($CONTENIDO['REQUISITOS']) ? $CONTENIDO['REQUISITOS'] : ''); ?>"></div>
                </div>

                <div class="grupo">
                    <h3>Carreras y Trimestres (uno por línea)</h3>
                    <div class="campo"><label>Carreras</label><textarea name="carreras_texto"><?php echo isset($CARRERAS) && is_array($CARRERAS) ? h(implode("\n", $CARRERAS)) : ''; ?></textarea></div>
                    <div class="campo"><label>Trimestres activos</label><textarea name="trimestres_texto"><?php echo isset($TRIMESTRES) && is_array($TRIMESTRES) ? h(implode("\n", $TRIMESTRES)) : ''; ?></textarea></div>
                </div>

                <div class="grupo">
                    <h3>FAQ - Preguntas Frecuentes</h3>
                    <div id="faq-lista">
                        <?php
                        $faqItems = isset($CONTENIDO['FAQ_ITEMS']) && is_array($CONTENIDO['FAQ_ITEMS']) ? $CONTENIDO['FAQ_ITEMS'] : array();
                        if (count($faqItems) > 0) {
                            foreach ($faqItems as $i => $item) {
                                echo '<div class="faq-fila"><input type="text" name="faq_pregunta[]" value="' . h(isset($item['pregunta']) ? $item['pregunta'] : '') . '" placeholder="Pregunta"><input type="text" name="faq_respuesta[]" value="' . h(isset($item['respuesta']) ? $item['respuesta'] : '') . '" placeholder="Respuesta"></div>';
                            }
                        } else {
                            echo '<div class="faq-fila"><input type="text" name="faq_pregunta[]" placeholder="Pregunta"><input type="text" name="faq_respuesta[]" placeholder="Respuesta"></div>';
                        }
                        ?>
                    </div>
                    <button type="button" class="add-fila" onclick="addFaq()">+ Agregar FAQ</button>
                </div>

                <button type="submit" name="guardar_textos" class="btn-guardar">Guardar todos los cambios</button>
            </form>
        </main>
    </div>
    <script>
    function addFaq() {
        var cont = document.getElementById('faq-lista');
        var div = document.createElement('div');
        div.className = 'faq-fila';
        div.innerHTML = '<input type="text" name="faq_pregunta[]" placeholder="Pregunta"><input type="text" name="faq_respuesta[]" placeholder="Respuesta">';
        cont.appendChild(div);
    }
    </script>
</body>
</html>