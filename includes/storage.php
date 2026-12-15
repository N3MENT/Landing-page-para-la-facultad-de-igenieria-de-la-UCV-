<?php
// Capa de almacenamiento abstracta - archivos locales con fallback
// Compatible PHP 5.2/5.3. Sin dependencias de base de datos por defecto.

require_once dirname(__FILE__) . '/../config/config.php';

class Storage {
    private static $use_json = true;
    private static $cache = array();
    private static $cache_ttl = 60; // segundos (TTL para caché en memoria)

    public static function init() {
        self::$use_json = function_exists('json_encode') && function_exists('json_decode');
        if (!is_dir(DATA_DIR)) {
            @mkdir(DATA_DIR, 0755, true);
        }
    }

    private static function getPath($file) {
        return DATA_DIR . $file;
    }

    public static function read($key) {
        $now = time();
        
        // Verificar caché estática con TTL
        if (isset(self::$cache[$key])) {
            $cached = self::$cache[$key];
            if ($now - $cached['time'] < self::$cache_ttl) {
                return $cached['data'];
            } else {
                // Expirado, limpiar
                unset(self::$cache[$key]);
            }
        }

        $file = self::getPath($key . '.json');
        if (!file_exists($file)) {
            return array();
        }
        $content = @file_get_contents($file);
        if ($content === false) {
            return array();
        }
        if (self::$use_json) {
            $data = json_decode($content, true);
            if (is_array($data)) {
                // Guardar en caché
                self::$cache[$key] = array('data' => $data, 'time' => $now);
                return $data;
            }
        }
        $data = @unserialize($content);
        if (is_array($data)) {
            self::$cache[$key] = array('data' => $data, 'time' => $now);
            return $data;
        }
        return array();
    }

    public static function write($key, $data) {
        $file = self::getPath($key . '.json');
        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            $fp = @fopen($file, 'w');
            if ($fp === false) {
                return false;
            }
        }
        if (function_exists('flock')) {
            @flock($fp, LOCK_EX);
        }
        if (self::$use_json) {
            $content = json_encode($data);
        } else {
            $content = serialize($data);
        }
        @ftruncate($fp, 0);
        @rewind($fp);
        @fwrite($fp, $content);
        if (function_exists('flock')) {
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        // Invalidar caché para esta clave tras escritura
        if (isset(self::$cache[$key])) {
            unset(self::$cache[$key]);
        }
        return true;
    }

    public static function append($key, $record) {
        $data = self::read($key);
        $data[] = $record;
        return self::write($key, $data);
    }

    public static function delete($key, $index) {
        $data = self::read($key);
        if (isset($data[$index])) {
            array_splice($data, $index, 1);
            return self::write($key, $data);
        }
        return false;
    }

    public static function update($key, $index, $record) {
        $data = self::read($key);
        if (isset($data[$index])) {
            $data[$index] = $record;
            return self::write($key, $data);
        }
        return false;
    }

    // Interfaz preparada para MySQL 5.0/5.1 (descomentar y configurar para activar)
    /*
    public static function mysqlConnect() {
        $conn = @mysql_connect('localhost', 'usuario', 'clave');
        if (!$conn) return false;
        @mysql_select_db('facultad_db', $conn);
        return $conn;
    }
    */
}

Storage::init();
?>