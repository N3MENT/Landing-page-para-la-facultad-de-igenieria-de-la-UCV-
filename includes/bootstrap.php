<?php
/**
 * Bootstrap Centralizado - Facultad de Ingeniería UCV
 * Inicializa entornos, configuración, sesiones y estado global optimizado.
 * Sprint 4: Integra env_loader, repository y error_handler.
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

// 1. Cargar variables de entorno (.env)
require_once dirname(__FILE__) . '/env_loader.php';

// 2. Cargar configuración de base de datos si está definida
if (EnvLoader::getBool('USE_DATABASE', false)) {
    define('USE_DATABASE', true);
    if (EnvLoader::get('DB_DRIVER')) define('DB_DRIVER', EnvLoader::get('DB_DRIVER'));
    if (EnvLoader::get('DB_HOST')) define('DB_HOST', EnvLoader::get('DB_HOST'));
    if (EnvLoader::getInt('DB_PORT')) define('DB_PORT', EnvLoader::getInt('DB_PORT'));
    if (EnvLoader::get('DB_NAME')) define('DB_NAME', EnvLoader::get('DB_NAME'));
    if (EnvLoader::get('DB_USER')) define('DB_USER', EnvLoader::get('DB_USER'));
    if (EnvLoader::get('DB_PASS') !== '') define('DB_PASS', EnvLoader::get('DB_PASS'));
}

// 3. Cargar capa de almacenamiento y autenticación
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/auth.php';
require_once dirname(__FILE__) . '/rate_limit.php';

// 4. Cargar capa de abstracción de datos (Repository)
require_once dirname(__FILE__) . '/repository.php';

// 5. Cargar manejador de errores globales
require_once dirname(__FILE__) . '/error_handler.php';

// Contenedor global de estado de la aplicación
global $CONTENIDO, $CARRERAS, $TRIMESTRES, $APP_STATE, $repository;

class Bootstrap {
    public static function init() {
        global $CONTENIDO, $CARRERAS, $TRIMESTRES, $APP_STATE, $repository;

        // Cargar contenido persistente desde el repositorio activo (JSON o BD)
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
                return strpos($c, '{{') === false && trim($c) !== '';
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
                return strpos($t, '{{') === false && trim($t) !== '';
            }));
        }

        $APP_STATE = array(
            'contenido' => $CONTENIDO,
            'carreras' => $CARRERAS,
            'trimestres' => $TRIMESTRES,
            'repository' => get_class($repository),
            'loaded_at' => microtime(true),
            'env' => EnvLoader::environment()
        );
    }
}

Bootstrap::init();
?>