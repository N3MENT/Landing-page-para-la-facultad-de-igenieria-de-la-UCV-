<?php
/**
 * Gestor de Variables de Entorno (.env)
 * Facultad de Ingeniería UCV
 * 
 * Permite separar configuración sensible del código fuente
 * y soportar múltiples entornos: development, staging, production.
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

class EnvLoader {
    private static $loaded = false;
    private static $env = array();

    /**
     * Cargar variables desde archivo .env
     */
    public static function load($envFile = null) {
        if (self::$loaded) {
            return;
        }

        $rootDir = dirname(__FILE__) . '/..';

        // Determinar entorno actual
        $env = isset($_SERVER['APP_ENV']) ? $_SERVER['APP_ENV'] : 'development';

        // Archivos .env en orden de prioridad
        $candidates = array();
        if ($envFile) {
            $candidates[] = $envFile;
        }
        $candidates[] = $rootDir . '/.env.' . $env;
        $candidates[] = $rootDir . '/.env';

        foreach ($candidates as $file) {
            if (file_exists($file) && is_readable($file)) {
                self::parseFile($file);
                break;
            }
        }

        self::$loaded = true;
    }

    /**
     * Parsear archivo .env línea por línea
     */
    private static function parseFile($file) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remover comillas si las hay
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }

            // Establecer como variable de entorno si no existe ya
            if (!isset($_ENV[$key]) && !isset($_SERVER[$key])) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
            self::$env[$key] = $value;
        }
    }

    /**
     * Obtener variable de entorno con valor por defecto
     */
    public static function get($key, $default = null) {
        if (!self::$loaded) {
            self::load();
        }
        return isset($_ENV[$key]) ? $_ENV[$key] : (isset($_SERVER[$key]) ? $_SERVER[$key] : $default);
    }

    /**
     * Obtener variable booleana
     */
    public static function getBool($key, $default = false) {
        $val = self::get($key, $default);
        if (is_bool($val)) {
            return $val;
        }
        return in_array(strtolower((string)$val), array('true', '1', 'yes', 'on'));
    }

    /**
     * Obtener variable numérica
     */
    public static function getInt($key, $default = 0) {
        $val = self::get($key, $default);
        return intval($val);
    }

    /**
     * Obtener el entorno actual
     */
    public static function environment() {
        return self::get('APP_ENV', 'development');
    }

    /**
     * Verificar si estamos en producción
     */
    public static function isProduction() {
        return self::environment() === 'production';
    }

    /**
     * Verificar si estamos en desarrollo
     */
    public static function isDevelopment() {
        return self::environment() === 'development';
    }

    /**
     * Verificar si estamos en staging
     */
    public static function isStaging() {
        return self::environment() === 'staging';
    }
}

// Cargar automáticamente al incluir el archivo
EnvLoader::load();
?>