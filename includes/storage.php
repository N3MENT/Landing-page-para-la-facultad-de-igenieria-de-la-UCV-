<?php
/**
 * Capa de Almacenamiento - Facultad de Ingeniería UCV
 * 
 * Soporta:
 * - Archivos locales (JSON legacy, desarrollo)
 * - Vercel Blob (producción serverless) para subida de archivos/imágenes
 * - Base de datos para contenido estructurado (via Repository)
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

/**
 * Cliente Vercel Blob para serverless
 */
class VercelBlobStorage {
    private static $token = null;
    private static $baseUrl = 'https://blob.vercel-storage.com';
    
    public static function init() {
        self::$token = defined('BLOB_READ_WRITE_TOKEN') ? BLOB_READ_WRITE_TOKEN : 
                       ($_ENV['BLOB_READ_WRITE_TOKEN'] ?? null);
    }
    
    private static function headers() {
        return [
            'Authorization' => 'Bearer ' . self::$token,
            'Content-Type' => 'application/json',
        ];
    }
    
    /**
     * Subir archivo a Vercel Blob
     * @param string $pathname Ruta/nombre del archivo (ej: "centro-estudiantes/ce_20260101_abc123.jpg")
     * @param string|resource $content Contenido del archivo
     * @param string $contentType MIME type
     * @return array ['success' => bool, 'url' => string, 'pathname' => string, 'error' => string|null]
     */
    public static function upload($pathname, $content, $contentType = 'application/octet-stream') {
        if (!self::$token) {
            return ['success' => false, 'error' => 'BLOB_READ_WRITE_TOKEN no configurado'];
        }
        
        $url = self::$baseUrl . '/' . ltrim($pathname, '/');
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_HTTPHEADER => array_merge(self::headers(), [
                'Content-Type: ' . $contentType,
                'x-vercel-blob-add-random-suffix: false',
            ]),
            CURLOPT_POSTFIELDS => is_resource($content) ? stream_get_contents($content) : $content,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 60,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            return ['success' => false, 'error' => 'cURL error: ' . $err];
        }
        
        if ($httpCode >= 400) {
            return ['success' => false, 'error' => "HTTP $httpCode: $response"];
        }
        
        $data = json_decode($response, true);
        return [
            'success' => true,
            'url' => $data['url'] ?? $url,
            'pathname' => $data['pathname'] ?? $pathname,
        ];
    }
    
    /**
     * Eliminar archivo de Vercel Blob
     */
    public static function delete($pathname) {
        if (!self::$token) return ['success' => false, 'error' => 'Token no configurado'];
        
        $url = self::$baseUrl . '/' . ltrim($pathname, '/');
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_HTTPHEADER => self::headers(),
            CURLOPT_RETURNTRANSFER => true,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return ['success' => $httpCode < 400, 'error' => $httpCode >= 400 ? $response : null];
    }
    
    /**
     * Listar archivos (opcional)
     */
    public static function list($prefix = '', $limit = 1000) {
        if (!self::$token) return ['success' => false, 'error' => 'Token no configurado'];
        
        $url = self::$baseUrl . '/list?limit=' . $limit . ($prefix ? '&prefix=' . urlencode($prefix) : '');
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => self::headers(),
            CURLOPT_RETURNTRANSFER => true,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) {
            return ['success' => false, 'error' => "HTTP $httpCode: $response"];
        }
        
        return ['success' => true, 'data' => json_decode($response, true)];
    }
}

/**
 * Clase Storage principal - mantiene compatibilidad con código legacy
 * Para contenido estructurado (config_textos, etc.) usa Repository
 * Para archivos binarios (imágenes, PDFs) usa Vercel Blob en producción
 */
class Storage {
    private static $use_json = true;
    private static $cache = [];
    private static $cache_ttl = 60;
    private static $blob_enabled = false;
    private static $supabase_storage_enabled = false;

    public static function init() {
        self::$use_json = function_exists('json_encode') && function_exists('json_decode');

        // Verificar si estamos en Vercel/producción con Blob
        self::$blob_enabled = defined('USE_DATABASE') && USE_DATABASE === true && 
                              (defined('BLOB_READ_WRITE_TOKEN') || !empty($_ENV['BLOB_READ_WRITE_TOKEN']));

        // Supabase Storage (API REST): usado cuando hay credenciales de Supabase
        // y no se configuró Vercel Blob. Es el modo por defecto en Vercel.
        if (!self::$blob_enabled && class_exists('Supabase') && Supabase::configured()) {
            self::$supabase_storage_enabled = true;
        }

        if (self::$blob_enabled) {
            VercelBlobStorage::init();
        }
        
        // Para desarrollo local, mantener directorio data/
        if (!self::$blob_enabled && !self::$supabase_storage_enabled && !is_dir(DATA_DIR)) {
            @mkdir(DATA_DIR, 0755, true);
        }
    }

    /** true si los archivos binarios se guardan en un servicio remoto */
    public static function usesRemoteStorage() {
        return self::$blob_enabled || self::$supabase_storage_enabled;
    }

    private static function getPath($file) {
        return DATA_DIR . $file;
    }

    // ========== MÉTODOS LEGACY (JSON local) - Solo para desarrollo ==========
    
    public static function read($key) {
        $now = time();
        
        if (isset(self::$cache[$key])) {
            $cached = self::$cache[$key];
            if ($now - $cached['time'] < self::$cache_ttl) {
                return $cached['data'];
            }
            unset(self::$cache[$key]);
        }

        // En producción con DB, esto no debería usarse para config_textos
        // Pero lo mantenemos para compatibilidad con archivos locales legacy
        if (self::$blob_enabled) {
            return [];
        }
        
        $file = self::getPath($key . '.json');
        if (!file_exists($file)) {
            return [];
        }
        $content = @file_get_contents($file);
        if ($content === false) return [];
        
        if (self::$use_json) {
            $data = json_decode($content, true);
            if (is_array($data)) {
                self::$cache[$key] = ['data' => $data, 'time' => $now];
                return $data;
            }
        }
        $data = @unserialize($content);
        if (is_array($data)) {
            self::$cache[$key] = ['data' => $data, 'time' => $now];
            return $data;
        }
        return [];
    }

    public static function write($key, $data) {
        if (self::$blob_enabled) {
            // En producción, config_textos se maneja via Repository/DB
            // Este método solo se usa para archivos legacy locales
            return true;
        }
        
        $file = self::getPath($key . '.json');
        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            $fp = @fopen($file, 'w');
            if ($fp === false) return false;
        }
        if (function_exists('flock')) @flock($fp, LOCK_EX);
        
        $content = self::$use_json ? json_encode($data, JSON_UNESCAPED_UNICODE) : serialize($data);
        @ftruncate($fp, 0);
        @rewind($fp);
        @fwrite($fp, $content);
        if (function_exists('flock')) @flock($fp, LOCK_UN);
        @fclose($fp);
        
        if (isset(self::$cache[$key])) unset(self::$cache[$key]);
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

    // ========== MÉTODOS PARA ARCHIVOS BINARIOS (Imágenes, PDFs) ==========
    
    /**
     * Subir archivo binario (imagen, PDF, etc.)
     * En desarrollo: guarda en data/uploads/ o data/centro-estudiantes/
     * En producción (Vercel): sube a Vercel Blob
     * 
     * @param string $subfolder Subcarpeta (ej: 'centro-estudiantes', 'departamentos', 'uploads')
     * @param string|resource $content Contenido del archivo
     * @param string $filename Nombre original del archivo
     * @param string $contentType MIME type
     * @return array ['success' => bool, 'url' => string, 'pathname' => string, 'error' => string|null]
     */
    public static function uploadFile($subfolder, $content, $filename, $contentType = 'application/octet-stream') {
        // Sanitizar nombre
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $basename = 'up_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
        $pathname = $subfolder . '/' . $basename;

        // Si $content es la ruta de un archivo temporal (subidas PHP), leer su contenido.
        // Corrige el bug que subía la cadena de ruta en lugar del archivo.
        if (is_string($content) && @is_file($content)) {
            $leido = @file_get_contents($content);
            if ($leido === false) {
                return ['success' => false, 'error' => 'No se pudo leer el archivo subido'];
            }
            $content = $leido;
        }
        
        if (self::$blob_enabled) {
            // Producción: Vercel Blob
            $result = VercelBlobStorage::upload($pathname, $content, $contentType);
            if ($result['success']) {
                return [
                    'success' => true,
                    'url' => $result['url'],
                    'pathname' => $result['pathname'],
                    'filename' => $basename,
                ];
            }
            return $result;
        }

        if (self::$supabase_storage_enabled) {
            // Producción: Supabase Storage (API REST)
            $result = SupabaseStorage::upload($pathname, $content, $contentType);
            if ($result['success']) {
                return [
                    'success' => true,
                    'url' => $result['url'],
                    'pathname' => $result['pathname'],
                    'filename' => $basename,
                ];
            }
            return $result;
        }

        // Desarrollo local: guardar en disco
        $dir = DATA_DIR . $subfolder . '/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filepath = $dir . $basename;
        $written = file_put_contents($filepath, $content);
        
        if ($written === false) {
            return ['success' => false, 'error' => 'No se pudo escribir archivo local'];
        }
        
        // URL relativa para desarrollo
        $relativeUrl = 'data/' . $subfolder . '/' . rawurlencode($basename);
        return [
            'success' => true,
            'url' => $relativeUrl,
            'pathname' => $relativeUrl,
            'filename' => $basename,
        ];
    }
    
    /**
     * Eliminar archivo binario
     */
    public static function deleteFile($pathname) {
        // Saneamiento anti path-traversal: sin "..", sin rutas absolutas
        $pathname = str_replace('\\', '/', (string)$pathname);
        $pathname = ltrim($pathname, '/');
        if ($pathname === '' || strpos($pathname, '..') !== false || preg_match('#^(/|([a-zA-Z]:))#', $pathname)) {
            return ['success' => false, 'error' => 'Ruta de archivo inválida'];
        }

        if (self::$blob_enabled) {
            // En producción, pathname puede ser URL completa o pathname de Blob
            if (str_starts_with($pathname, 'http')) {
                // Extraer pathname de la URL
                $parsed = parse_url($pathname);
                $pathname = ltrim($parsed['path'], '/');
            }
            return VercelBlobStorage::delete($pathname);
        }

        if (self::$supabase_storage_enabled) {
            // Supabase Storage: si llega una URL pública, extraer la ruta tras el bucket
            if (str_starts_with($pathname, 'http')) {
                $parsed = parse_url($pathname);
                $path = ltrim($parsed['path'], '/');
                $prefijo = 'storage/v1/object/public/' . rawurlencode(Supabase::bucket()) . '/';
                $pos = strpos($path, $prefijo);
                if ($pos !== false) {
                    $pathname = rawurldecode(substr($path, $pos + strlen($prefijo)));
                } else {
                    return ['success' => false, 'error' => 'URL no pertenece al bucket configurado'];
                }
            }
            return SupabaseStorage::delete($pathname);
        }

        // Desarrollo local: eliminar de disco
        // (el pathname devuelto por uploadFile() en local ya incluye "data/")
        $rel = (strpos($pathname, 'data/') === 0) ? substr($pathname, 5) : $pathname;
        $filepath = DATA_DIR . $rel;
        if (file_exists($filepath)) {
            return ['success' => @unlink($filepath), 'error' => null];
        }
        return ['success' => true, 'error' => 'Archivo no existe'];
    }
    
    /**
     * Obtener URL pública de un archivo
     */
    public static function getFileUrl($pathname) {
        if (self::$blob_enabled && str_starts_with($pathname, 'http')) {
            return $pathname; // Ya es URL completa de Blob
        }
        // Desarrollo: URL relativa
        return $pathname;
    }
}

Storage::init();