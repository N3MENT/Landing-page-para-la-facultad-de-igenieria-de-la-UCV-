<?php
/**
 * Configuración general - Facultad de Ingeniería UCV
 * Compatible PHP 8.1+ (Vercel) y PHP 5.2+ (Legacy)
 * 
 * En producción (Vercel): valores desde .env / variables de entorno
 * En desarrollo local: valores por defecto en este archivo
 */

// Cargar .env si existe (para desarrollo local con phpdotenv)
if (file_exists(dirname(__FILE__) . '/../.env') && class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__FILE__) . '/..');
    $dotenv->load();
}

// Carga temprana de .env SIN dependencias de Composer.
// Garantiza que env() vea los valores sin importar el orden de inclusión de archivos.
// En Vercel no existe .env: se usan las variables de entorno del proyecto.
if (!function_exists('cargar_env_temprano')) {
    function cargar_env_temprano() {
        static $cargado = false;
        if ($cargado) {
            return;
        }
        $cargado = true;
        $archivo = dirname(__FILE__) . '/../.env';
        if (!is_readable($archivo)) {
            return;
        }
        $lineas = @file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lineas)) {
            return;
        }
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
                continue;
            }
            list($k, $v) = explode('=', $linea, 2);
            $k = trim($k);
            $v = trim($v);
            if (preg_match('/^"(.*)"$/', $v, $m)) {
                $v = $m[1];
            } elseif (preg_match("/^'(.*)'$/", $v, $m)) {
                $v = $m[1];
            }
            // No pisar valores ya definidos por el entorno (Vercel / putenv)
            if ($k === '' || getenv($k) !== false || isset($_ENV[$k]) || isset($_SERVER[$k])) {
                continue;
            }
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
            @putenv($k . '=' . $v);
        }
    }
    cargar_env_temprano();
}

// Helper para obtener variable de entorno con fallback
if (!function_exists('env')) {
    function env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false) return $val;
        return isset($_ENV[$key]) ? $_ENV[$key] : $default;
    }
}

if (!function_exists('envBool')) {
    function envBool($key, $default = false) {
        $val = strtolower(env($key, ''));
        return in_array($val, ['true', '1', 'yes', 'on'], true) ? true : ($default ? true : false);
    }
}

if (!function_exists('envInt')) {
    function envInt($key, $default = 0) {
        $val = env($key, '');
        return $val !== '' ? (int)$val : $default;
    }
}

// ============================================================
// Constantes de la aplicación
// ============================================================
define('APP_NAME', env('APP_NAME', 'Facultad de Ingeniería UCV'));
define('APP_VERSION', '1.0.0');
define('BASE_URL', env('BASE_URL', ''));
define('DATA_DIR', dirname(__FILE__) . '/../data/');

// ============================================================
// Credenciales del panel docente
// ============================================================
define('ADMIN_USER', env('ADMIN_USER', 'admin'));
define('ADMIN_PASS_HASH', env('ADMIN_PASS_HASH', '$2y$12$LO0vDEVhKPpgSS4NqI23DemYXqaraSnAA/Kh/VBgEUJ8QYNiv5xca'));

// ============================================================
// Sesión
// ============================================================
define('SESSION_NAME', env('SESSION_NAME', 'facultad_admin'));
define('SESSION_TTL', envInt('SESSION_TTL', 3600));

// ============================================================
// Configuración de Base de Datos
// ============================================================
define('USE_DATABASE', envBool('USE_DATABASE', false));
define('DB_DRIVER', env('DB_DRIVER', 'pgsql'));
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', envInt('DB_PORT', 5432));
define('DB_NAME', env('DB_NAME', 'facultad_ucv'));
define('DB_USER', env('DB_USER', 'postgres'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_SSL_MODE', env('DB_SSL_MODE', 'require'));

// ============================================================
// Vercel Blob Storage
// ============================================================
if (env('BLOB_READ_WRITE_TOKEN')) {
    define('BLOB_READ_WRITE_TOKEN', env('BLOB_READ_WRITE_TOKEN'));
}

// ============================================================
// Supabase (persistencia vía API REST + Storage)
// Prioridad de almacenamiento en producción:
//   1. Supabase      (SUPABASE_URL + SUPABASE_SERVICE_KEY)
//   2. Base de datos (USE_DATABASE=true + DB_*)
//   3. Archivos JSON (solo desarrollo local)
//
// Variables aceptadas para la clave privada (en orden de prioridad):
//   SUPABASE_SERVICE_KEY  (nombre clásico / legacy service_role)
//   SUPABASE_SECRET_KEY   (nombres nuevos de Supabase: sb_secret_...)
//   SUPABASE_KEY
// ============================================================
define('SUPABASE_URL', rtrim(env('SUPABASE_URL', ''), "/ \t\n\r"));
define('SUPABASE_SERVICE_KEY', env('SUPABASE_SERVICE_KEY', env('SUPABASE_SECRET_KEY', env('SUPABASE_KEY', ''))));
define('SUPABASE_STORAGE_BUCKET', env('SUPABASE_STORAGE_BUCKET', 'uploads'));

// ============================================================
// Seguridad
// ============================================================
define('CSRF_SECRET', env('CSRF_SECRET', ''));
define('ADMIN_ALLOWED_IP', env('ADMIN_ALLOWED_IP', '127.0.0.1'));

// ============================================================
// Almacenamiento legacy (archivos JSON)
// ============================================================
define('USE_MYSQL', false); // Legacy
define('STORAGE_FILE', DATA_DIR . 'contenido.json');
define('INSCRIPCIONES_FILE', DATA_DIR . 'inscripciones.json');
define('PRECIOS_FILE', DATA_DIR . 'precios.json');
define('HORARIOS_FILE', DATA_DIR . 'horarios.json');
define('EVENTOS_FILE', DATA_DIR . 'eventos.json');

// ============================================================
// Placeholders vacíos del sitio (defaults para desarrollo local)
// En producción se sobrescriben desde DB via bootstrap.php
// ============================================================
$CONTENIDO = array(
    // Identidad
    'NOMBRE_INSTITUCION' => '{{NOMBRE_INSTITUCION}}',
    'ANO_FUNDACION' => '{{ANO_FUNDACION}}',
    'SIGLA_O_EMBLEMA' => '{{SIGLA_O_EMBLEMA}}',
    'LEMA_FACULTAD' => '{{LEMA_FACULTAD}}',

    // Hero
    'HERO_VIDEO_URL' => '{{HERO_VIDEO_URL}}',
    'HERO_POSTER_URL' => '{{HERO_POSTER_URL}}',
    'HERO_IMAGEN_URL' => '{{HERO_IMAGEN_URL}}',
    'TITULO_FACULTAD' => '{{TITULO_FACULTAD}}',
    'SUBTITULO_HERO' => '{{SUBTITULO_HERO}}',

    // Logos
    'LOGO_ISOTIPO_URL' => '{{LOGO_ISOTIPO_URL}}',
    'LOGO_ESCUELA_URL' => '{{LOGO_ESCUELA_URL}}',
    'LOGOS_OTROS_URL' => '{{LOGOS_OTROS_URL}}',

    // CTA
    'CTA_INSCRIPCION' => '{{CTA_INSCRIPCION}}',
    'CTA_CONTACTO_O_VISITA' => '{{CTA_CONTACTO_O_VISITA}}',
    'CTA_VER_PROGRAMAS' => '{{CTA_VER_PROGRAMAS}}',
    'CTA_PENSUM_URL' => '',
    'CTA_TRAMITES_URL' => '',
    'CTA_MAS_NOTICIAS_URL' => '',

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

    // Misión, Visión y Valores
    'MISION_TEXTO' => '{{MISION_TEXTO}}',
    'VISION_TEXTO' => '{{VISION_TEXTO}}',
    'VALORES_TEXTO' => '{{VALORES_TEXTO}}',

    // Investigación (página propia)
    'INV_EYEBROW' => 'Área de Investigación',
    'INV_TITULO' => 'Investigación',
    'INV_INTRO' => 'Un espacio para el avance del conocimiento, la producción científica y la búsqueda de soluciones a los problemas de nuestro entorno.',
    'INV_DIRECCION_TITULO' => 'Dirección de Investigación',
    'INV_DIRECCION_SUBTITULO' => 'La investigación como función esencial de la Universidad.',
    'INV_DIRECCION_LEAD_TITULO' => 'Una función esencial',
    'INV_DIRECCION_LEAD' => 'Sistema abierto y flexible, responsable de implementar las políticas de investigación en armonía con los principios académicos de la institución.',
    'INV_DIRECCION_TEXTO_1' => 'La investigación constituye una función esencial de la Universidad, tanto para el avance del conocimiento como para su aplicación y solución a problemas específicos. Representa un sistema abierto y flexible, responsable de implementar las políticas de investigación, en armonía con los principios académicos que sustentan la Universidad en su rol generador del conocimiento, realizando actividades para actualización, revisión y ajustes de la investigación en forma focalizada y en el marco de los estándares nacionales e internacionales tradicionalmente aceptados y reconocidos por la comunidad científica, tecnológica y disciplinaria, por los términos de referencia que determinan la acreditación de esas actividades a nivel institucional.',
    'INV_DIRECCION_TEXTO_2' => 'Lo anterior se materializa mediante investigaciones de excelencia fundamentadas en el desarrollo de un pensamiento crítico y autónomo que respondan a los desafíos de un entorno dinámico, que mejore la calidad de vida de las personas y de la institución con base en la valoración del ser humano, el desarrollo de la creatividad y la cooperación interinstitucional, comunitaria y empresarial.',
    'INV_MV_TITULO' => 'Misión y Visión',
    'INV_MV_SUBTITULO' => 'El compromiso del área de investigación con la formación y la sociedad.',
    'INV_MISION_TITULO' => 'Misión',
    'INV_MISION_TEXTO' => 'Formación de personal altamente calificado mediante el desarrollo de investigaciones imbricadas en la producción y difusión del saber, en estrecha vinculación con los programas académicos de Pregrado y Posgrado, a través de la generación de soluciones a problemas socioeconómicos, culturales y políticos que promuevan a un ser humano integral.',
    'INV_VISION_TITULO' => 'Visión',
    'INV_VISION_TEXTO' => 'Se representa en ser un centro para la reflexión que contribuya con el proceso de construcción de una comunidad académica y creativa, orientada a garantizar la pertinencia y eficiencia de la sociedad de un ser humano armoniosamente relacionado con su entorno regional, nacional y global.',
    'INV_LINEAS_TITULO' => 'Líneas de Investigación',
    'INV_LINEAS_INTRO' => 'Las Líneas de Investigación Institucionales constituyen aspectos fundamentales que determinan la identidad y la razón de ser de las instituciones. Expresan la actividad científica y académica del contexto y se manifiestan a través de los distintos aspectos estructurales, organizacionales, filosóficos y académicos que conforman y expresan la institución, instituyéndose en determinantes de la actividad científica que se cumple en todas y cada una de las instancias, equipos y centros de investigación.',
    'INV_LINEA_1_TITULO' => 'Línea de Investigación Institucional',
    'INV_LINEA_1_TEXTO' => 'Es una plataforma teórica, conceptual y metodológica que tiene un compromiso sistemático institucional para generar corrientes de pensamiento cuyos avances y definiciones permitan enriquecer la producción y la divulgación de conocimientos.',
    'INV_LINEA_2_TITULO' => 'Líneas de Investigación Asociada',
    'INV_LINEA_2_TEXTO' => 'Para la determinación de las líneas asociadas de investigación se articularon las áreas temáticas, de las cuales además se desprenden los tópicos emergentes correspondientes a cada una de las líneas matrices de investigación previamente definidas.',
    'INV_LINEA_3_TITULO' => 'Áreas Temáticas',
    'INV_LINEA_3_TEXTO' => 'Uno de los criterios que permite definir tanto las líneas institucionales como las líneas asociadas es la identificación de un área temática del cual forman parte. Esa identificación propicia variadas investigaciones y la interactividad intelectual e investigativa.',
    'INV_POLITICAS_TITULO' => 'Políticas de Investigación',
    'INV_POLITICAS_SUBTITULO' => 'Orientadas a organizar, coordinar, fomentar y apoyar la actividad investigativa de la institución.',
    'INV_POLITICAS_TEXTO' => 'Las políticas de investigación están dirigidas a organizar la actividad investigativa, coordinar, fomentar y apoyar las actividades desarrolladas por las unidades académicas y los investigadores de la Universidad en las distintas áreas del conocimiento, lo cual conduce a la producción de conocimientos y su transferencia a los sectores prioritarios de la sociedad. A largo plazo se espera construir una nueva práctica de investigación comprometida, endógena, dialógica, transdisciplinaria, colectiva y activa que produzca conocimiento situado y pertinente para la vida. Se trata de consolidar los mecanismos existentes a través de los cuales se desarrollan las actividades de investigación, así como construir y consolidar aquellos que sean necesarios para una gestión que permita potenciar las capacidades actuales.',
    'INV_OBJETIVOS_TITULO' => 'Objetivos de las Políticas Institucionales',
    'INV_OBJETIVO_1' => 'Fortalecer la capacidad de investigación, así como la construcción y difusión del conocimiento dentro y desde la universidad, con miras a hacer aportes al desarrollo del pensamiento.',
    'INV_OBJETIVO_2' => 'Fomentar la formación de equipos de investigación transdisciplinarios, la inserción de éstos en redes de investigación nacional e internacional y su acceso a fuentes de financiamiento externas.',
    'INV_OBJETIVO_3' => 'Fortalecer los vínculos entre la investigación, la docencia y la extensión, de tal manera que el conocimiento científico, tecnológico y humanístico se transforme en un elemento enriquecedor e integrador del conocimiento y su aplicación a la realidad nacional.',
    'INV_OBJETIVO_4' => 'Asegurar que los trabajos de grado y tesis doctorales tengan la rigurosidad científica y académica requerida.',

    // Noticias
    'NOTICIA_LIDER_TITULO' => '{{NOTICIA_LIDER_TITULO}}',
    'NOTICIA_LIDER_FECHA' => '{{NOTICIA_LIDER_FECHA}}',
    'NOTICIA_LIDER_RESUMEN' => '{{NOTICIA_LIDER_RESUMEN}}',
    'NOTICIA_LIDER_IMG' => '{{NOTICIA_LIDER_IMG}}',
    'CTA_MAS_NOTICIAS' => '{{CTA_MAS_NOTICIAS}}',

    // Proyección y Talento Estudiantil
    'TALENTO_TITULO' => '',
    'TALENTO_TEXTO' => '',
    'TALENTO_IMAGEN' => '',
    'TALENTO_BOTON' => '',
    'TALENTO_ENLACE' => '',

    // Accesos Directos (URLs)
    'ACCESO_CALENDARIO_URL' => '',
    'ACCESO_PROGRAMACION_URL' => '',
    'ACCESO_TEG_URL' => '',
    'ACCESO_SERVICIO_URL' => '',
    'ACCESO_CAMPUS_URL' => '',
    'ACCESO_CONTROL_URL' => '',

    // Calendario Académico (encabezado)
    'CALENDARIO_TITULO' => 'Calendario Académico',
    'CALENDARIO_INTRO' => 'Consulta los días hábiles de clase, feriados, evaluaciones y actividades del período. La información se actualiza desde el panel docente.',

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
    'BIOGRAFIA' => '{{BIOGRAFIA}}',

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
    'ENLACE_INST_4' => '{{ENLACE_INST_4}}',
    'ENLACE_INST_1_URL' => '',
    'ENLACE_INST_2_URL' => '',
    'ENLACE_INST_3_URL' => '',
    'ENLACE_INST_4_URL' => '',
    'ENLACE_LEGAL_1' => '{{ENLACE_LEGAL_1}}',
    'ENLACE_LEGAL_2' => '{{ENLACE_LEGAL_2}}',
    'ENLACE_LEGAL_3' => '{{ENLACE_LEGAL_3}}',
    'ENLACE_LEGAL_1_URL' => '',
    'ENLACE_LEGAL_2_URL' => '',
    'ENLACE_LEGAL_3_URL' => '',
    'BIBLIOTECA_TITULO' => '',
    'BIBLIOTECA_NOTA' => '',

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
    'REQUISITOS' => '{{REQUISITOS}}',

    // Biblioteca
    'LIBRO_TITULO_1' => '{{LIBRO_TITULO_1}}',
    'LIBRO_AUTOR_1' => '{{LIBRO_AUTOR_1}}',
    'LIBRO_ARCHIVO_1' => '{{LIBRO_ARCHIVO_1}}',
    'LIBRO_DESC_1' => '{{LIBRO_DESC_1}}',

    // Departamentos (grilla 3x2 en la landing)
    'DEPARTAMENTOS_TITULO' => '{{DEPARTAMENTOS_TITULO}}',
    'DEPARTAMENTO_NOMBRE_1' => '{{DEPARTAMENTO_NOMBRE_1}}',
    'DEPARTAMENTO_NOMBRE_2' => '{{DEPARTAMENTO_NOMBRE_2}}',
    'DEPARTAMENTO_NOMBRE_3' => '{{DEPARTAMENTO_NOMBRE_3}}',
    'DEPARTAMENTO_NOMBRE_4' => '{{DEPARTAMENTO_NOMBRE_4}}',
    'DEPARTAMENTO_NOMBRE_5' => '{{DEPARTAMENTO_NOMBRE_5}}',
    'DEPARTAMENTO_NOMBRE_6' => '{{DEPARTAMENTO_NOMBRE_6}}',
    'DEPARTAMENTO_IMG_1' => '{{DEPARTAMENTO_IMG_1}}',
    'DEPARTAMENTO_IMG_2' => '{{DEPARTAMENTO_IMG_2}}',
    'DEPARTAMENTO_IMG_3' => '{{DEPARTAMENTO_IMG_3}}',
    'DEPARTAMENTO_IMG_4' => '{{DEPARTAMENTO_IMG_4}}',
    'DEPARTAMENTO_IMG_5' => '{{DEPARTAMENTO_IMG_5}}',
    'DEPARTAMENTO_IMG_6' => '{{DEPARTAMENTO_IMG_6}}',

    // Centro de Estudiantes (página propia)
    'CE_EYEBROW' => 'Representación estudiantil',
    'CE_TITULO' => 'Centro de Estudiantes',
    'CE_INTRO' => 'Somos el espacio de representación, acompañamiento y encuentro de los estudiantes de la Facultad de Ingeniería. Defendemos tus derechos, impulsamos iniciativas y te conectamos con los recursos que necesitas para tu formación integral.',
    'CE_CTA_1_TEXTO' => 'Contáctanos',
    'CE_CTA_1_ENLACE' => '#ce-contacto',
    'CE_CTA_2_TEXTO' => 'Conoce nuestros servicios',
    'CE_CTA_2_ENLACE' => '#ce-servicios',
    'CE_NAV_1_TEXTO' => 'Funciones y Servicios',
    'CE_NAV_1_ENLACE' => '#ce-servicios',
    'CE_NAV_2_TEXTO' => 'Junta Directiva',
    'CE_NAV_2_ENLACE' => '#ce-junta',
    'CE_NAV_3_TEXTO' => 'Recursos y Anuncios',
    'CE_NAV_3_ENLACE' => '#ce-recursos',
    'CE_NAV_4_TEXTO' => 'Contacto y Reportes',
    'CE_NAV_4_ENLACE' => '#ce-contacto',

    // Funciones y Servicios
    'CE_SERVICIOS_TITULO' => 'Funciones y Servicios',
    'CE_SERVICIOS_SUBTITULO' => 'Trabajamos para que tu experiencia académica sea más completa, justa y participativa. Estas son las áreas en las que puedes contar con nosotros.',
    'CE_SERVICIO_1_TITULO' => 'Representación Estudiantil',
    'CE_SERVICIO_1_TEXTO' => 'Somos tu voz ante las autoridades de la Facultad. Canalizamos inquietudes, damos seguimiento a solicitudes y promovemos la participación en los espacios de decisión.',
    'CE_SERVICIO_1_ITEMS' => "Vocería ante consejos y comisiones\nAcompañamiento en trámites académicos\nDefensa de derechos estudiantiles",
    'CE_SERVICIO_2_TITULO' => 'Apoyo Académico y Recursos',
    'CE_SERVICIO_2_TEXTO' => 'Facilitamos material de estudio, orientación académica y acceso a la biblioteca, además de acompañar los procesos de inscripción, pensum y evaluación.',
    'CE_SERVICIO_2_ITEMS' => "Guías y material de apoyo\nOrientación sobre pensum y trámites\nEnlace con la Biblioteca de la Facultad",
    'CE_SERVICIO_3_TITULO' => 'Actividades y Comunidad',
    'CE_SERVICIO_3_TEXTO' => 'Organizamos jornadas, talleres y actividades culturales y deportivas para fortalecer la convivencia y el sentido de pertenencia entre los estudiantes.',
    'CE_SERVICIO_3_ITEMS' => "Jornadas, talleres y charlas\nActividades culturales y deportivas\nVoluntariado y proyectos estudiantiles",

    // Junta Directiva
    'CE_JUNTA_TITULO' => 'Junta Directiva',
    'CE_JUNTA_SUBTITULO' => 'Representantes electos para el período vigente. Los cargos se renuevan según el reglamento del Centro de Estudiantes.',
    'CE_JUNTA_NOTA' => 'La conformación de la junta directiva se actualiza al inicio de cada período académico. Este espacio está reservado para las fotografías y los datos oficiales de cada representante.',
    'CE_MIEMBRO_1_CARGO' => 'Presidencia',
    'CE_MIEMBRO_1_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_1_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_1_INICIALES' => 'PR',
    'CE_MIEMBRO_1_FOTO' => '',
    'CE_MIEMBRO_2_CARGO' => 'Vicepresidencia',
    'CE_MIEMBRO_2_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_2_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_2_INICIALES' => 'VP',
    'CE_MIEMBRO_2_FOTO' => '',
    'CE_MIEMBRO_3_CARGO' => 'Secretaría Académica',
    'CE_MIEMBRO_3_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_3_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_3_INICIALES' => 'SA',
    'CE_MIEMBRO_3_FOTO' => '',
    'CE_MIEMBRO_4_CARGO' => 'Secretaría de Organización',
    'CE_MIEMBRO_4_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_4_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_4_INICIALES' => 'SO',
    'CE_MIEMBRO_4_FOTO' => '',
    'CE_MIEMBRO_5_CARGO' => 'Tesorería',
    'CE_MIEMBRO_5_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_5_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_5_INICIALES' => 'TR',
    'CE_MIEMBRO_5_FOTO' => '',
    'CE_MIEMBRO_6_CARGO' => 'Vocería de Comunicaciones',
    'CE_MIEMBRO_6_NOMBRE' => 'Por designar',
    'CE_MIEMBRO_6_PERIODO' => 'Período 2026–2027',
    'CE_MIEMBRO_6_INICIALES' => 'CO',
    'CE_MIEMBRO_6_FOTO' => '',

    // Recursos y Anuncios
    'CE_RECURSOS_TITULO' => 'Recursos y Anuncios',
    'CE_RECURSOS_SUBTITULO' => 'Documentos, enlaces y convocatorias de interés para la comunidad estudiantil de Ingeniería.',
    'CE_RECURSO_1_TIPO' => 'Anuncio',
    'CE_RECURSO_1_TITULO' => 'Convocatoria a comisiones y voluntariado',
    'CE_RECURSO_1_TEXTO' => 'Participa en las comisiones de trabajo del Centro de Estudiantes y suma tu experiencia en actividades académicas, culturales y de extensión.',
    'CE_RECURSO_1_ENLACE' => 'index.php?tab=eventos#programas',
    'CE_RECURSO_1_ENLACE_TEXTO' => 'Ver convocatorias',
    'CE_RECURSO_2_TIPO' => 'Recurso académico',
    'CE_RECURSO_2_TITULO' => 'Guías de estudio y material de apoyo',
    'CE_RECURSO_2_TEXTO' => 'Consulta los libros y materiales disponibles para los alumnos de la Escuela de Ingeniería y refuerza los contenidos de tus asignaturas.',
    'CE_RECURSO_2_ENLACE' => 'biblioteca.php',
    'CE_RECURSO_2_ENLACE_TEXTO' => 'Ir a la Biblioteca',
    'CE_RECURSO_3_TIPO' => 'Normativa',
    'CE_RECURSO_3_TITULO' => 'Reglamento y derechos estudiantiles',
    'CE_RECURSO_3_TEXTO' => 'Conoce tus derechos, deberes y los procedimientos para presentar solicitudes o reportes dentro de la Facultad de Ingeniería.',
    'CE_RECURSO_3_ENLACE' => 'mailto:centro.estudiantes@ucv.ve?subject=Solicitud%20de%20reglamento%20estudiantil',
    'CE_RECURSO_3_ENLACE_TEXTO' => 'Solicitar el reglamento',
    'CE_RECURSO_4_TIPO' => 'Académico',
    'CE_RECURSO_4_TITULO' => 'Pensum y ficha de carrera',
    'CE_RECURSO_4_TEXTO' => 'Revisa las asignaturas, créditos y el plan de estudios vigente para organizar tu avance académico semestre a semestre.',
    'CE_RECURSO_4_ENLACE' => 'index.php?tab=catalogo#programas',
    'CE_RECURSO_4_ENLACE_TEXTO' => 'Consultar pensum',

    // Contacto y Reportes
    'CE_CONTACTO_TITULO' => 'Canal de Contacto y Reportes',
    'CE_CONTACTO_SUBTITULO' => 'Escríbenos para consultas académicas, solicitudes de apoyo o reportes. Tu mensaje será tratado de forma confidencial por la junta directiva.',
    'CE_FORM_NOMBRE_LABEL' => 'Nombre y apellido',
    'CE_FORM_EMAIL_LABEL' => 'Correo electrónico',
    'CE_FORM_CARRERA_LABEL' => 'Carrera / Semestre',
    'CE_FORM_CARRERA_PLACEHOLDER' => 'Ingeniería Civil · 5.º semestre',
    'CE_FORM_MOTIVO_LABEL' => 'Motivo',
    'CE_FORM_MOTIVO_OPCIONES' => "Consulta académica\nSolicitud de apoyo\nReporte o denuncia\nPropuesta o actividad\nOtro",
    'CE_FORM_MENSAJE_LABEL' => 'Mensaje',
    'CE_FORM_MENSAJE_PLACEHOLDER' => 'Cuéntanos con detalle tu consulta, solicitud o reporte.',
    'CE_FORM_BOTON' => 'Enviar mensaje',
    'CE_FORM_PRIVACIDAD' => 'Tus datos solo se usarán para gestionar tu solicitud y darte respuesta.',
    'CE_FORM_OK' => '¡Gracias por escribirnos! Tu mensaje fue recibido y la junta directiva le dará seguimiento.',
    'CE_PANEL_TITULO' => 'Otras vías de contacto',
    'CE_PANEL_TEXTO' => 'También puedes escribirnos directamente o visitarnos en la Facultad de Ingeniería.',
    'CE_CORREO' => 'centro.estudiantes@ucv.ve',
    'CE_CORREO_LABEL' => 'Correo institucional',
    'CE_HORARIO_LABEL' => 'Horario de atención',
    'CE_HORARIO' => 'Lunes a viernes · 8:00 a 17:00',
    'CE_UBICACION_LABEL' => 'Ubicación',
    'CE_UBICACION' => 'Módulo del Centro de Estudiantes, Facultad de Ingeniería',
    'CE_INSTAGRAM' => 'https://www.instagram.com/',
    'CE_X' => 'https://x.com/',

    // La Escuela (Identidad, Historia y Autoridades)
    'ESCUELA_TITULO' => 'Nuestra Escuela',
    'ESCUELA_SUBTITULO' => 'Tradición, excelencia académica e innovación en Ingeniería Mecánica desde la Universidad Central de Venezuela.',
    'ESCUELA_HISTORIA_TITULO' => 'Reseña Histórica',
    'ESCUELA_HISTORIA_TEXTO_1' => 'La Escuela de Ingeniería Mecánica de la Universidad Central de Venezuela fue fundada en 1958, consolidándose como uno de los pilares de la formación en ingeniería del país. Desde sus inicios, ha formado profesionales comprometidos con el desarrollo tecnológico, industrial y social de Venezuela.',
    'ESCUELA_HISTORIA_TEXTO_2' => 'A lo largo de su trayectoria, la Escuela ha evolucionado en respuesta a los retos de la industria y la ciencia, actualizando sus planes de estudio, fortaleciendo sus laboratorios y promoviendo la investigación aplicada en áreas clave como la energía, el diseño mecánico, la automatización y la producción.',
    'ESCUELA_HISTORIA_TEXTO_3' => 'Hoy continúa siendo referencia nacional e internacional en la formación de ingenieros mecánicos íntegros, con vocación de servicio, pensamiento crítico y capacidad de innovación.',
    'ESCUELA_HISTORIA_IMAGEN' => '',
    'ESCUELA_MISION_TITULO' => 'Misión',
    'ESCUELA_MISION' => 'Formar ingenieros mecánicos integrales, con sólidos conocimientos científicos y tecnológicos, capaces de diseñar, gestionar e innovar soluciones que contribuyan al desarrollo sostenible del país.',
    'ESCUELA_VISION_TITULO' => 'Visión',
    'ESCUELA_VISION' => 'Ser una escuela de referencia nacional e internacional por la excelencia de su formación académica, su investigación aplicada y su compromiso con la sociedad.',
    'ESCUELA_OBJETIVOS_TITULO' => 'Objetivos Institucionales',
    'ESCUELA_OBJETIVO_1' => 'Formación integral de pregrado y postgrado.',
    'ESCUELA_OBJETIVO_2' => 'Generación de investigación aplicada y vinculación con la industria.',
    'ESCUELA_OBJETIVO_3' => 'Extensión universitaria y compromiso social.',
    'ESCUELA_AUTORIDADES_TITULO' => 'Autoridades de la Escuela',
    'ESCUELA_AUTORIDADES_SUBTITULO' => 'Equipo directivo y académico que orienta la gestión de la Escuela de Ingeniería Mecánica.',
    'ESCUELA_DIRECTOR_CARGO' => 'Director(a) de Escuela',
    'ESCUELA_DIRECTOR_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_DIRECTOR_CORREO' => 'direccion.mecanica@ucv.ve',
    'ESCUELA_DIRECTOR_UBICACION' => 'Edificio de Ingeniería Mecánica, Piso X, Oficina de Dirección',
    'ESCUELA_DIRECTOR_FOTO' => '',
    'ESCUELA_JEFE_1_CARGO' => 'Jefe Dpto. de Conversión de Energía',
    'ESCUELA_JEFE_1_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_JEFE_1_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_JEFE_2_CARGO' => 'Jefe Dpto. de Diseño de Máquinas y Sistemas de Producción',
    'ESCUELA_JEFE_2_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_JEFE_2_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_JEFE_3_CARGO' => 'Jefe Dpto. de Mecánica Aplicada y Tecnologías de Manufactura',
    'ESCUELA_JEFE_3_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_JEFE_3_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_JEFE_4_CARGO' => 'Jefe Dpto. de Ciencias Aplicadas y Humanísticas',
    'ESCUELA_JEFE_4_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_JEFE_4_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_COORD_1_CARGO' => 'Coord. Académica / UAA',
    'ESCUELA_COORD_1_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_COORD_1_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_COORD_2_CARGO' => 'Coord. de Investigación / TEG',
    'ESCUELA_COORD_2_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_COORD_2_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_COORD_3_CARGO' => 'Coord. de Pasantías y Servicio Comunitario',
    'ESCUELA_COORD_3_NOMBRE' => 'Prof. [Nombre y Apellido]',
    'ESCUELA_COORD_3_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_ORGANIGRAMA_TITULO' => 'Organigrama y Directorio de Contactos',
    'ESCUELA_ORGANIGRAMA_IMAGEN' => '',
    'ESCUELA_DIRECTORIO_TITULO' => 'Directorio Rápido de Oficinas',
    'ESCUELA_OFICINA_1_NOMBRE' => 'Secretaría de Dirección',
    'ESCUELA_OFICINA_1_CORREO' => 'secretaria.eim@ucv.ve',
    'ESCUELA_OFICINA_1_HORARIO' => '8:30 a.m. - 12:30 p.m.',
    'ESCUELA_OFICINA_2_NOMBRE' => 'Control de Estudios (Taquilla Mecánica)',
    'ESCUELA_OFICINA_2_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_OFICINA_2_HORARIO' => '[Horario]',
    'ESCUELA_OFICINA_3_NOMBRE' => 'Sala de Computación / Soporte',
    'ESCUELA_OFICINA_3_CORREO' => '[correo@ucv.ve]',
    'ESCUELA_OFICINA_3_HORARIO' => '[Horario]'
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

// ============================================================
// Cargar valores guardados desde archivos JSON (solo desarrollo local)
// En producción (USE_DATABASE=true) esto se ignora y se carga desde DB via bootstrap.php
// ============================================================
if (!defined('USE_DATABASE') || USE_DATABASE !== true) {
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
}