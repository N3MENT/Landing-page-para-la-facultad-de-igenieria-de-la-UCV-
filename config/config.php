<?php
// Configuración general - Facultad de Ingeniería
// Compatible PHP 5.2/5.3. Sin [], sin ??, sin tipado estricto.

define('APP_NAME', 'Facultad de Ingeniería');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '');
define('DATA_DIR', dirname(__FILE__) . '/../data/');

// Credenciales iniciales del panel docente (CAMBIAR EN PRIMER USO)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', '00000000');

// Sesión
define('SESSION_NAME', 'facultad_admin');
define('SESSION_TTL', 3600);

// Almacenamiento
define('USE_MYSQL', false);
define('STORAGE_FILE', DATA_DIR . 'contenido.json');
define('INSCRIPCIONES_FILE', DATA_DIR . 'inscripciones.json');
define('PRECIOS_FILE', DATA_DIR . 'precios.json');
define('HORARIOS_FILE', DATA_DIR . 'horarios.json');
define('EVENTOS_FILE', DATA_DIR . 'eventos.json');

// Placeholders vacíos del sitio (rellenar desde Panel Docente o editar este archivo)
$CONTENIDO = array(
    // Identidad
    'NOMBRE_INSTITUCION' => '{{NOMBRE_INSTITUCION}}',
    'ANO_FUNDACION' => '{{ANO_FUNDACION}}',
    'SIGLA_O_EMBLEMA' => '{{SIGLA_O_EMBLEMA}}',
    'LEMA_FACULTAD' => '{{LEMA_FACULTAD}}',

    // Hero
    'HERO_VIDEO_URL' => '{{HERO_VIDEO_URL}}',
    'HERO_POSTER_URL' => '{{HERO_POSTER_URL}}',
    'TITULO_FACULTAD' => '{{TITULO_FACULTAD}}',
    'SUBTITULO_HERO' => '{{SUBTITULO_HERO}}',

    // CTA
    'CTA_INSCRIPCION' => '{{CTA_INSCRIPCION}}',
    'CTA_CONTACTO_O_VISITA' => '{{CTA_CONTACTO_O_VISITA}}',
    'CTA_VER_PROGRAMAS' => '{{CTA_VER_PROGRAMAS}}',

    // Manifiesto
    'MANIFIESTO_LINEA_1' => '{{MANIFIESTO_LINEA_1}}',
    'MANIFIESTO_LINEA_2' => '{{MANIFIESTO_LINEA_2}}',
    'MANIFIESTO_TEXTO' => '{{MANIFIESTO_TEXTO}}',
    'MANIFIESTO_CTA' => '{{MANIFIESTO_CTA}}',

    // Grilla 2x2
    'ETIQUETA_DESCUBRIR' => '{{ETIQUETA_DESCUBRIR}}',
    'PILAR_1' => '{{PILAR_1}}',
    'PILAR_2' => '{{PILAR_2}}',
    'PILAR_3' => '{{PILAR_3}}',
    'PILAR_4' => '{{PILAR_4}}',

    // Noticias
    'NOTICIA_LIDER_TITULO' => '{{NOTICIA_LIDER_TITULO}}',
    'NOTICIA_LIDER_FECHA' => '{{NOTICIA_LIDER_FECHA}}',
    'NOTICIA_LIDER_RESUMEN' => '{{NOTICIA_LIDER_RESUMEN}}',
    'NOTICIA_LIDER_IMG' => '{{NOTICIA_LIDER_IMG}}',
    'CTA_MAS_NOTICIAS' => '{{CTA_MAS_NOTICIAS}}',

    // Noticias secundarias
    'CATEGORIA_NOTICIA_2' => '{{CATEGORIA_NOTICIA_2}}',
    'TITULO_NOTICIA_2' => '{{TITULO_NOTICIA_2}}',
    'FECHA_NOTICIA_2' => '{{FECHA_NOTICIA_2}}',
    'CATEGORIA_NOTICIA_3' => '{{CATEGORIA_NOTICIA_3}}',
    'TITULO_NOTICIA_3' => '{{TITULO_NOTICIA_3}}',
    'FECHA_NOTICIA_3' => '{{FECHA_NOTICIA_3}}',
    'CATEGORIA_NOTICIA_4' => '{{CATEGORIA_NOTICIA_4}}',
    'TITULO_NOTICIA_4' => '{{TITULO_NOTICIA_4}}',
    'FECHA_NOTICIA_4' => '{{FECHA_NOTICIA_4}}',
    'IMAGEN_NOTICIA_2' => '{{IMAGEN_NOTICIA_2}}',
    'IMAGEN_NOTICIA_3' => '{{IMAGEN_NOTICIA_3}}',
    'IMAGEN_NOTICIA_4' => '{{IMAGEN_NOTICIA_4}}',

    // Galería
    'GALERIA_1' => '{{GALERIA_1}}',
    'GALERIA_2' => '{{GALERIA_2}}',
    'GALERIA_3' => '{{GALERIA_3}}',

    // Redes sociales
    'REDES_1' => '{{REDES_1}}',
    'REDES_2' => '{{REDES_2}}',
    'REDES_3' => '{{REDES_3}}',
    'REDES_4' => '{{REDES_4}}',

    // Perfiles
    'PERFIL_IMG_1' => '{{PERFIL_IMG_1}}',
    'PERFIL_IMG_2' => '{{PERFIL_IMG_2}}',
    'PERFIL_IMG_3' => '{{PERFIL_IMG_3}}',
    'CITA_DESTACADA' => '{{CITA_DESTACADA}}',
    'AUTOR_CITA' => '{{AUTOR_CITA}}',
    'ENLACE_PERFIL' => '{{ENLACE_PERFIL}}',

    // Buscador / Áreas
    'TITULO_AREAS' => '{{TITULO_AREAS}}',
    'AREAS_LISTA' => '{{AREA_1}} | {{AREA_2}} | {{AREA_3}} | {{AREA_4}} | {{AREA_5}}',

    // Entorno / Footer
    'TITULAR_ENTORNO' => '{{TITULAR_ENTORNO}}',
    'TEXTO_ENTORNO' => '{{TEXTO_ENTORNO}}',
    'CTA_ENTORNO' => '{{CTA_ENTORNO}}',
    'DIRECCION' => '{{DIRECCION}}',
    'TELEFONO' => '{{TELEFONO}}',
    'COPYRIGHT' => '{{COPYRIGHT}}',

    // Inscripción
    'NUMERO_SOLICITUD_PREFIJO' => 'SOL-',
    'MENSAJE_CONFIRMACION' => '{{MENSAJE_CONFIRMACION}}',

    // Enlaces footer
    'ENLACE_INST_1' => '{{ENLACE_INST_1}}',
    'ENLACE_INST_2' => '{{ENLACE_INST_2}}',
    'ENLACE_INST_3' => '{{ENLACE_INST_3}}',
    'ENLACE_LEGAL_1' => '{{ENLACE_LEGAL_1}}',
    'ENLACE_LEGAL_2' => '{{ENLACE_LEGAL_2}}',
    'ENLACE_LEGAL_3' => '{{ENLACE_LEGAL_3}}',

    // FAQ
    'FAQ_ITEMS' => array(),

    // Ficha de Carrera
    'TITULO_CATALOGO' => '{{TITULO_CATALOGO}}',
    'TITULO_OTORGADO' => '{{TITULO_OTORGADO}}',
    'CODIGO_OFICIAL' => '{{CODIGO_OFICIAL}}',
    'DURACION_TRIMESTRES' => '{{DURACION_TRIMESTRES}}',
    'MODALIDAD' => '{{MODALIDAD}}',
    'CREDITOS' => '{{CREDITOS}}',
    'PLAN_ESTUDIOS' => '{{PLAN_ESTUDIOS}}',
    'REQUISITOS' => '{{REQUISITOS}}'
);

// Carreras para select dinámico
$CARRERAS = array(
    '{{CARRERA_1}}',
    '{{CARRERA_2}}',
    '{{CARRERA_3}}',
    '{{CARRERA_4}}'
);

// Trimestres activos
$TRIMESTRES = array(
    '{{TRIMESTRE_1}}',
    '{{TRIMESTRE_2}}',
    '{{TRIMESTRE_3}}'
);

// Cargar valores guardados desde el Panel Docente (sobreescriben placeholders vacíos)
if (is_dir(DATA_DIR)) {
    $archivoTextos = DATA_DIR . 'config_textos.json';
    if (file_exists($archivoTextos)) {
        $contenidoGuardado = @file_get_contents($archivoTextos);
        if ($contenidoGuardado !== false) {
            $datosGuardados = json_decode($contenidoGuardado, true);
            if (is_array($datosGuardados)) {
                foreach ($datosGuardados as $clave => $valor) {
                    $CONTENIDO[$clave] = $valor;
                }
            }
        }
    }

    $archivoCarreras = DATA_DIR . 'config_carreras.json';
    if (file_exists($archivoCarreras)) {
        $carrerasGuardadas = @file_get_contents($archivoCarreras);
        if ($carrerasGuardadas !== false) {
            $datosCarreras = json_decode($carrerasGuardadas, true);
            if (is_array($datosCarreras)) {
                $CARRERAS = array_values(array_filter($datosCarreras));
            }
        }
    }

    $archivoTrimestres = DATA_DIR . 'config_trimestres.json';
    if (file_exists($archivoTrimestres)) {
        $trimestresGuardados = @file_get_contents($archivoTrimestres);
        if ($trimestresGuardados !== false) {
            $datosTrimestres = json_decode($trimestresGuardados, true);
            if (is_array($datosTrimestres)) {
                $TRIMESTRES = array_values(array_filter($datosTrimestres));
            }
        }
    }
}

// IP permitida para acceso oculto al panel docente
// Cambiar por la IP del administrador. Ejemplo: define('ADMIN_ALLOWED_IP', '192.168.1.50');
define('ADMIN_ALLOWED_IP', '127.0.0.1');
?>