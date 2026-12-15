<?php
/**
 * Control de Limitación de Intentos (Rate Limiting)
 * Previene ataques de fuerza bruta en logins y paneles críticos.
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

class RateLimit {
    private static $lockout_seconds = 10; // 10 segundos por cada intento fallido

    private static function getLogFile() {
        return DATA_DIR . 'rate_limit.json';
    }

    private static function readData() {
        $file = self::getLogFile();
        if (!file_exists($file)) {
            return array();
        }
        $content = @file_get_contents($file);
        $data = $content ? @json_decode($content, true) : array();
        return is_array($data) ? $data : array();
    }

    private static function writeData($data) {
        $file = self::getLogFile();
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    /**
     * Devuelve segundos restantes de bloqueo, o 0 si está permitido.
     */
    public static function check($identifier) {
        $data = self::readData();
        $now = time();

        if (isset($data[$identifier])) {
            $record = $data[$identifier];
            $locked_until = isset($record['locked_until']) ? (int)$record['locked_until'] : 0;
            if ($locked_until > $now) {
                return $locked_until - $now; // segundos restantes
            }
            // Bloqueo expirado: limpiar
            if ($locked_until > 0 && $locked_until <= $now) {
                unset($data[$identifier]);
                self::writeData($data);
            }
        }
        return 0;
    }

    /**
     * Registra un intento fallido: bloquea 10 segundos por cada intento.
     */
    public static function hit($identifier) {
        $data = self::readData();
        $now = time();

        $attempts = 1;
        if (isset($data[$identifier]) && isset($data[$identifier]['attempts'])) {
            $attempts = ((int)$data[$identifier]['attempts']) + 1;
        }

        $data[$identifier] = array(
            'attempts' => $attempts,
            'last_attempt' => $now,
            'locked_until' => $now + self::$lockout_seconds
        );
        self::writeData($data);
    }

    public static function clear($identifier) {
        $data = self::readData();
        if (isset($data[$identifier])) {
            unset($data[$identifier]);
            self::writeData($data);
        }
    }
}
?>