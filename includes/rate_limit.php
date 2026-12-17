<?php
/**
 * Control de Limitación de Intentos (Rate Limiting)
 * Previene ataques de fuerza bruta en logins y paneles críticos.
 *
 * Modos:
 * - Remoto (Supabase / BD relacional): persiste en registros_app bajo la
 *   clave "rate_limit" (lista de identificadores con contador y ventana).
 * - Local (JSON): archivo data/rate_limit.json (desarrollo).
 *
 * API:
 *   RateLimit::check($id, $max = 5, $window = 300)  -> segundos restantes (0 = permitido)
 *   RateLimit::hit($id, $max = 5, $window = 300)    -> registra un intento fallido
 *   RateLimit::reset($id)                           -> limpia el contador
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/repository.php';

class RateLimit {
    /** Clave maestra en el repositorio */
    const KEY = 'rate_limit';

    /** Segundos de bloqueo tras exceder el máximo */
    private static $lockout_seconds = 10;

    private static function isRemote() {
        return class_exists('RepositoryFactory') && RepositoryFactory::isRemote();
    }

    /**
     * Lee todos los contadores como arreglo asociativo id => ['hits'=>n,'window'=>ts,'blocked_until'=>ts]
     */
    private static function readData() {
        if (self::isRemote()) {
            global $repository;
            if (!$repository) return array();
            try {
                $filas = $repository->read(self::KEY);
            } catch (Exception $e) {
                error_log('RateLimit read: ' . $e->getMessage());
                return array();
            }
            $data = array();
            if (is_array($filas)) {
                foreach ($filas as $f) {
                    // read() puede devolver lista positional de objetos
                    if (isset($f[0]) && is_array($f[0]) && !isset($f['id'])) {
                        $f = $f[0];
                    }
                    if (isset($f['id']) && is_array($f)) {
                        $data[$f['id']] = $f;
                    } elseif (is_array($f) && count($f) === 1) {
                        // fallback: venía como ["<id>" => info]
                        foreach ($f as $k => $v) {
                            if (is_array($v)) $data[$k] = $v;
                        }
                    }
                }
            }
            return $data;
        }

        $file = DATA_DIR . 'rate_limit.json';
        if (!file_exists($file)) {
            return array();
        }
        $content = @file_get_contents($file);
        $data = $content ? @json_decode($content, true) : array();
        return is_array($data) ? $data : array();
    }

    private static function writeData($data) {
        if (self::isRemote()) {
            global $repository;
            if (!$repository) return;
            try {
                $repository->write(self::KEY, array_values($data));
            } catch (Exception $e) {
                error_log('RateLimit write: ' . $e->getMessage());
            }
            return;
        }

        $file = DATA_DIR . 'rate_limit.json';
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    /**
     * Devuelve segundos restantes de bloqueo, o 0 si está permitido.
     * Compatible con las dos formas de llamada existentes:
     *   check($id)               -> usa defaults (5 intentos / 300 s)
     *   check($id, $max, $window)-> define sus propios límites
     */
    public static function check($identifier, $max = 5, $window = 300) {
        $identifier = (string)$identifier;
        $data = self::readData();

        if (!isset($data[$identifier])) {
            return 0;
        }

        $entry = $data[$identifier];
        $now = time();

        // ¿Está bloqueado?
        if (!empty($entry['blocked_until']) && (int)$entry['blocked_until'] > $now) {
            return (int)$entry['blocked_until'] - $now;
        }

        // ¿Ventana expirada? -> reiniciar
        $windowStart = !empty($entry['window']) ? (int)$entry['window'] : 0;
        if (($now - $windowStart) > $window) {
            unset($data[$identifier]);
            self::writeData($data);
            return 0;
        }

        // Aún no superó el máximo
        if ((int)($entry['hits'] ?? 0) < $max) {
            return 0;
        }

        // Superó el máximo -> bloquear
        $blocked = $now + self::$lockout_seconds;
        $data[$identifier]['blocked_until'] = $blocked;
        self::writeData($data);
        return self::$lockout_seconds;
    }

    /**
     * Registra un intento fallido. Llamar después de cada intento inválido.
     */
    public static function hit($identifier, $max = 5, $window = 300) {
        $identifier = (string)$identifier;
        $data = self::readData();
        $now = time();

        if (!isset($data[$identifier]) || (($now - (int)($data[$identifier]['window'] ?? 0)) > $window)) {
            $data[$identifier] = array(
                'id' => $identifier,
                'hits' => 0,
                'window' => $now,
                'blocked_until' => 0,
            );
        }

        $data[$identifier]['hits'] = (int)$data[$identifier]['hits'] + 1;
        $data[$identifier]['actualizado_en'] = $now;

        if ($data[$identifier]['hits'] >= $max) {
            $data[$identifier]['blocked_until'] = $now + self::$lockout_seconds;
        }

        self::writeData($data);
        return $data[$identifier]['hits'];
    }

    /**
     * Limpia el contador tras un intento exitoso.
     */
    public static function reset($identifier) {
        $identifier = (string)$identifier;
        $data = self::readData();
        if (isset($data[$identifier])) {
            unset($data[$identifier]);
            self::writeData($data);
        }
    }

    /** Alias de compatibilidad usado por el panel de login. */
    public static function clear($identifier) {
        return self::reset($identifier);
    }
}
