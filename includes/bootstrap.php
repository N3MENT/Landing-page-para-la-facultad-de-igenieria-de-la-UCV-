<?php
/**
 * Bootstrap Centralizado - Facultad de Ingeniería UCV
 * Inicializa entornos, configuración, sesiones y estado global.
 * Compatible con desarrollo local y producción serverless (Vercel).
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

// 1. Cargar variables de entorno (.env) - PRIMERO
require_once dirname(__FILE__) . '/env_loader.php';

// 2. Cargar configuración de base de datos desde .env
// (guardado con defined() para evitar el aviso "Constant already defined")
if (EnvLoader::getBool('USE_DATABASE', false) && !defined('USE_DATABASE')) {
    define('USE_DATABASE', true);
}
if (defined('USE_DATABASE') && USE_DATABASE === true) {
    if (EnvLoader::get('DB_DRIVER') && !defined('DB_DRIVER')) define('DB_DRIVER', EnvLoader::get('DB_DRIVER'));
    if (EnvLoader::get('DB_HOST') && !defined('DB_HOST')) define('DB_HOST', EnvLoader::get('DB_HOST'));
    if (EnvLoader::getInt('DB_PORT') && !defined('DB_PORT')) define('DB_PORT', EnvLoader::getInt('DB_PORT'));
    if (EnvLoader::get('DB_NAME') && !defined('DB_NAME')) define('DB_NAME', EnvLoader::get('DB_NAME'));
    if (EnvLoader::get('DB_USER') && !defined('DB_USER')) define('DB_USER', EnvLoader::get('DB_USER'));
    if (EnvLoader::get('DB_PASS') !== '' && EnvLoader::get('DB_PASS') !== null && !defined('DB_PASS')) define('DB_PASS', EnvLoader::get('DB_PASS'));
    if (EnvLoader::get('DB_SSL_MODE') && !defined('DB_SSL_MODE')) define('DB_SSL_MODE', EnvLoader::get('DB_SSL_MODE'));
    
    // Vercel Blob
    if (EnvLoader::get('BLOB_READ_WRITE_TOKEN') && !defined('BLOB_READ_WRITE_TOKEN')) {
        define('BLOB_READ_WRITE_TOKEN', EnvLoader::get('BLOB_READ_WRITE_TOKEN'));
    }
    
    // Session config
    if (EnvLoader::getInt('SESSION_TTL') && !defined('SESSION_TTL')) define('SESSION_TTL', EnvLoader::getInt('SESSION_TTL'));
    if (EnvLoader::get('SESSION_NAME') && !defined('SESSION_NAME')) define('SESSION_NAME', EnvLoader::get('SESSION_NAME'));
    if (EnvLoader::get('CSRF_SECRET') && !defined('CSRF_SECRET')) define('CSRF_SECRET', EnvLoader::get('CSRF_SECRET'));
    
    // Admin credentials
    if (EnvLoader::get('ADMIN_USER') && !defined('ADMIN_USER')) define('ADMIN_USER', EnvLoader::get('ADMIN_USER'));
    if (EnvLoader::get('ADMIN_PASS_HASH') && !defined('ADMIN_PASS_HASH')) define('ADMIN_PASS_HASH', EnvLoader::get('ADMIN_PASS_HASH'));
}

// 3. Cargar capa de almacenamiento y autenticación
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/auth.php';
require_once dirname(__FILE__) . '/rate_limit.php';

// 4. Cargar capa de abstracción de datos (Repository)
require_once dirname(__FILE__) . '/repository.php';

// 4b. Mapa de tablas normalizadas -> placeholders del sitio
require_once dirname(__FILE__) . '/modulos_map.php';

// 4c. Overrides guardados desde el panel docente (precedencia sobre la vista)
require_once dirname(__FILE__) . '/admin_overrides.php';

// 5. Cargar manejador de errores globales
require_once dirname(__FILE__) . '/error_handler.php';

// 6. Contenedor global de estado de la aplicación
global $CONTENIDO, $CARRERAS, $TRIMESTRES, $APP_STATE, $repository;

// Inicializar arrays globales con defaults de config.php
$CONTENIDO = $CONTENIDO ?? [];
$CARRERAS = $CARRERAS ?? [];
$TRIMESTRES = $TRIMESTRES ?? [];
// Instantánea del contenido efectivo al inicio de la petición: permite a
// admin_overrides_guardar_cambios() detectar únicamente lo editado en el panel.
$CONTENIDO_BASE = array();

class Bootstrap {
    public static function init() {
        global $CONTENIDO, $CARRERAS, $TRIMESTRES, $APP_STATE, $repository, $CONTENIDO_BASE;

        // En producción remota (Supabase o BD relacional), cargar desde el repositorio
        $isProduction = RepositoryFactory::isRemote();

        // En producción serverless, cargar desde DB
        if ($isProduction && $repository) {
            // Cargar contenido persistente desde el repositorio activo
            $saved_contenido = $repository->read('contenido');
            if (!empty($saved_contenido) && is_array($saved_contenido)) {
                foreach ($saved_contenido as $k => $v) {
                    $CONTENIDO[$k] = $v;
                }
            }
            
            // Claves usadas por el Panel Docente (admin/textos.php)
            $saved_textos = $repository->read('config_textos');
            if (!empty($saved_textos) && is_array($saved_textos)) {
                foreach ($saved_textos as $k => $v) {
                    $CONTENIDO[$k] = $v;
                }
            }

            // Cargar carreras personalizadas si existen
            $saved_carreras = $repository->read('carreras');
            if (!empty($saved_carreras) && is_array($saved_carreras)) {
                $CARRERAS = $saved_carreras;
            }
            $saved_carreras_cfg = $repository->read('config_carreras');
            if (!empty($saved_carreras_cfg) && is_array($saved_carreras_cfg)) {
                $CARRERAS = array_values(array_filter($saved_carreras_cfg, function($c) {
                    return is_string($c) && strpos($c, '{{') === false && trim($c) !== '';
                }));
            }

            // Cargar trimestres si existen
            $saved_trimestres = $repository->read('trimestres');
            if (!empty($saved_trimestres) && is_array($saved_trimestres)) {
                $TRIMESTRES = $saved_trimestres;
            }
            $saved_trimestres_cfg = $repository->read('config_trimestres');
            if (!empty($saved_trimestres_cfg) && is_array($saved_trimestres_cfg)) {
                $TRIMESTRES = array_values(array_filter($saved_trimestres_cfg, function($t) {
                    return is_string($t) && strpos($t, '{{') === false && trim($t) !== '';
                }));
            }
        }

        // 7. Tablas normalizadas de Supabase -> $CONTENIDO / $CARRERAS / $TRIMESTRES
        //    (una sola petición; solo sobrescribe valores no vacíos)
        if (class_exists('ModulosMap')) {
            ModulosMap::aplicar($CONTENIDO, $CARRERAS, $TRIMESTRES);
        }

        // 8. Ediciones del panel docente: tienen la última palabra sobre la vista
        if (function_exists('admin_overrides_aplicar')) {
            admin_overrides_aplicar($CONTENIDO);
        }
        $CONTENIDO_BASE = $CONTENIDO;

        $APP_STATE = [
            'contenido' => $CONTENIDO,
            'carreras' => $CARRERAS,
            'trimestres' => $TRIMESTRES,
            'repository' => $repository ? get_class($repository) : 'none',
            'loaded_at' => microtime(true),
            'env' => EnvLoader::environment(),
            'production' => $isProduction,
        ];
    }
}

// Auto-inicializar
Bootstrap::init();