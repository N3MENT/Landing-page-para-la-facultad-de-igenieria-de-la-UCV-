<?php
/**
 * Mapa de tablas normalizadas -> contenidos del sitio.
 *
 * Una sola petición a la vista v_modulos_contenido devuelve:
 *  - todos los placeholders del sitio (NOMBRE_INSTITUCION, HERO_*, CE_*, INV_*, ...)
 *  - los listados en JSON (CARRERAS, TRIMESTRES, EVENTOS, PRECIOS, HORARIOS, ...)
 *
 * El adaptador aplica los valores NO VACÍOS por encima de config_textos,
 * por lo que el panel admin sigue funcionando para los campos que aún no
 * se llenaron en las tablas nuevas.
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}
require_once dirname(__FILE__) . '/supabase.php';

class ModulosMap
{
    private static $cargado = false;
    private static $escalares = array();
    private static $listas = array();

    /** Alias usados por el repositorio -> columna JSON de la vista */
    private static $alias = array(
        'precios'                 => 'PRECIOS',
        'horarios'                => 'HORARIOS',
        'eventos'                 => 'EVENTOS',
        'config_carreras'         => 'CARRERAS',
        'carreras'                => 'CARRERAS_DETALLE',
        'config_trimestres'       => 'TRIMESTRES',
        'trimestres'              => 'TRIMESTRES',
        'config_galeria'          => 'GALERIA',
        'galeria'                 => 'GALERIA',
        'galeria_resenas'         => 'GALERIA',
        'biblioteca'              => 'BIBLIOTECA',
        'biblioteca_libros'       => 'BIBLIOTECA',
        'departamentos'           => 'DEPARTAMENTOS',
        'noticias'                => 'NOTICIAS',
        'areas_busqueda'          => 'AREAS',
        'faq'                     => 'FAQS',
        'investigacion_lineas'    => 'INV_LINEAS_LISTA',
        'investigacion_objetivos' => 'INV_OBJETIVOS_LISTA',
        'ce_servicios'            => 'CE_SERVICIOS_LISTA',
        'ce_junta_miembros'       => 'CE_JUNTA_LISTA',
        'ce_recursos'             => 'CE_RECURSOS_LISTA',
        'contactos'               => 'CONTACTOS',
        'inscripciones'           => 'INSCRIPCIONES',
        'mensajes_contacto'       => 'CONTACTOS',
    );

    /** Fuerza una recarga (tras escribir desde el panel) */
    public static function invalidate()
    {
        self::$cargado = false;
        self::$escalares = array();
        self::$listas = array();
    }

    /**
     * Carga la vista una sola vez por petición.
     * @return array escalares listos para $CONTENIDO
     */
    public static function cargar()
    {
        if (self::$cargado) {
            return self::$escalares;
        }
        self::$cargado = true;

        if (!Supabase::configured()) {
            return self::$escalares;
        }

        $res = Supabase::rest('GET', 'v_modulos_contenido', null, array(), array(
            'select' => '*',
            'limit'  => '1',
        ));

        if ($res['status'] !== 200 || !is_array($res['body']) || !isset($res['body'][0]) || !is_array($res['body'][0])) {
            return self::$escalares; // vista aún no creada: sigue todo con config_textos
        }

        $fila = $res['body'][0];
        foreach ($fila as $clave => $valor) {
            if (is_string($valor)) {
                $primero = substr($valor, 0, 1);
                if ($primero === '[' || $primero === '{') {
                    $decodificado = json_decode($valor, true);
                    if (is_array($decodificado)) {
                        $valor = $decodificado;
                    }
                }
            }
            if (is_object($valor)) {
                $valor = (array)$valor;
            }
            if (is_array($valor)) {
                self::$listas[$clave] = $valor;
                continue;
            }
            if ($valor === null) {
                continue;
            }
            self::$escalares[$clave] = $valor;
        }

        return self::$escalares;
    }

    /**
     * Aplica los valores de las tablas sobre los globals del sitio.
     * Solo sobrescribe cuando el valor es real (no vacío ni {{placeholder}}).
     */
    public static function aplicar(&$contenido, &$carreras = null, &$trimestres = null)
    {
        $escalares = self::cargar();
        foreach ($escalares as $clave => $valor) {
            $texto = trim((string)$valor);
            if ($texto === '' || strpos($texto, '{{') === 0) {
                continue;
            }
            $contenido[$clave] = $valor;
        }

        if ($carreras !== null) {
            $nombres = self::lista('config_carreras');
            $limpios = array();
            foreach ($nombres as $nombre) {
                $nombre = is_scalar($nombre) ? trim((string)$nombre) : '';
                if ($nombre !== '' && strpos($nombre, '{{') === false) {
                    $limpios[] = $nombre;
                }
            }
            if (!empty($limpios)) {
                $carreras = array_values($limpios);
            }
        }

        if ($trimestres !== null) {
            $vals = self::lista('config_trimestres');
            $limpios = array();
            foreach ($vals as $val) {
                $val = is_scalar($val) ? trim((string)$val) : '';
                if ($val !== '') {
                    $limpios[] = $val;
                }
            }
            if (!empty($limpios)) {
                $trimestres = array_values($limpios);
            }
        }
    }

    /**
     * Devuelve un listado mapeado, o array() si no hay datos en la tabla.
     */
    public static function lista($clave)
    {
        self::cargar();
        if (!isset(self::$alias[$clave])) {
            return array();
        }
        $columna = self::$alias[$clave];
        if (!isset(self::$listas[$columna]) || !is_array(self::$listas[$columna])) {
            return array();
        }
        return self::$listas[$columna];
    }
}
