<?php
/**
 * Cliente REST de Supabase - Facultad de Ingeniería UCV
 *
 * Permite persistir datos (PostgREST) y subir archivos (Supabase Storage)
 * desde el entorno serverless de Vercel, sin sistema de archivos local.
 *
 * Variables de entorno requeridas:
 *   SUPABASE_URL              Ej: https://xxxxxxxx.supabase.co
 *   SUPABASE_SECRET_KEY       Clave privada sb_secret_... (nueva de Supabase)
 *                             o SUPABASE_SERVICE_KEY (service_role clásica)
 *   SUPABASE_STORAGE_BUCKET   (opcional) Bucket de storage, por defecto: uploads
 *
 * Compatibilidad: PHP 8.1+ con ext-curl (disponible en el runtime vercel-php).
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

class Supabase
{
    /** @return bool */
    public static function configured()
    {
        $url = defined('SUPABASE_URL') ? SUPABASE_URL : '';
        $key = defined('SUPABASE_SERVICE_KEY') ? SUPABASE_SERVICE_KEY : '';
        return ($url !== '' && $key !== '');
    }

    public static function url()
    {
        return rtrim(defined('SUPABASE_URL') ? SUPABASE_URL : '', '/');
    }

    public static function key()
    {
        return defined('SUPABASE_SERVICE_KEY') ? SUPABASE_SERVICE_KEY : '';
    }

    public static function bucket()
    {
        $b = defined('SUPABASE_STORAGE_BUCKET') ? SUPABASE_STORAGE_BUCKET : 'uploads';
        $b = trim($b, '/');
        return $b !== '' ? $b : 'uploads';
    }

    /**
     * Petición genérica a la API REST de Supabase.
     *
     * @param string $method  GET|POST|PATCH|PUT|DELETE
     * @param string $path    Ruta relativa, ej: /rest/v1/config_textos
     * @param array|null $body   Cuerpo JSON (se serializa)
     * @param array $headers  Cabeceras extra
     * @param array $query    Parámetros de query string
     * @return array{status:int, body:mixed, raw:string, error:?string}
     */
    public static function request($method, $path, $body = null, $headers = array(), $query = array())
    {
        if (!self::configured()) {
            return array('status' => 0, 'body' => null, 'raw' => '', 'error' => 'Supabase no configurado');
        }

        $url = self::url() . $path;
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $hdrs = array_merge(array(
            'apikey: ' . self::key(),
            'Authorization: Bearer ' . self::key(),
            'Accept: application/json',
        ), $headers);

        $payload = null;
        if ($body !== null) {
            $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
            if ($payload === false) {
                return array('status' => 0, 'body' => null, 'raw' => '', 'error' => 'json_encode falló');
            }
            if (!in_array('Content-Type: application/json', $hdrs, true)) {
                $hdrs[] = 'Content-Type: application/json';
            }
        }

        $raw = null;
        $err = '';
        $status = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_CUSTOMREQUEST => strtoupper($method),
                CURLOPT_HTTPHEADER => $hdrs,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
            ));
            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            }

            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            // curl_close() está obsoleto desde PHP 8.5 (no hace falta cerrarlo)
            if (PHP_VERSION_ID < 80500) {
                curl_close($ch);
            }
        } elseif (function_exists('stream_context_create')) {
            // Fallback sin cURL (streams HTTP) para máxima portabilidad
            $contexto = stream_context_create(array(
                'http' => array(
                    'method' => strtoupper($method),
                    'header' => implode("\r\n", $hdrs),
                    'content' => ($payload !== null) ? $payload : '',
                    'timeout' => 30,
                    'ignore_errors' => true,
                ),
                'ssl' => array(
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ),
            ));
            $raw = @file_get_contents($url, false, $contexto);
            $status = 0;
            $cabeceras = array();
            if (function_exists('http_get_last_response_headers')) {
                $cabeceras = http_get_last_response_headers();
            } else {
                // PHP < 8.5: variable local predefinida (referencia dinámica
                // para no activar la deprecación de PHP 8.5+)
                $nombreCabeceras = 'http_response_header';
                if (isset($$nombreCabeceras) && is_array($$nombreCabeceras)) {
                    $cabeceras = $$nombreCabeceras;
                }
            }
            if (count($cabeceras) > 0 && preg_match('#\s(\d{3})\s#', (string)$cabeceras[0], $m)) {
                $status = (int) $m[1];
            }
            if ($raw === false) {
                $err = 'file_get_contents falló (revisa allow_url_fopen y certificados)';
            }
        } else {
            $err = 'Ni cURL ni streams HTTP disponibles';
        }

        if ($raw === false || $err !== '') {
            error_log('Supabase HTTP error: ' . $err);
            return array('status' => 0, 'body' => null, 'raw' => '', 'error' => 'HTTP: ' . $err);
        }

        $decoded = json_decode($raw, true);
        $error = null;
        if ($status >= 400) {
            $msg = is_array($decoded) && isset($decoded['message'])
                ? $decoded['message']
                : (is_array($decoded) && isset($decoded['error']) ? $decoded['error'] : $raw);
            $error = 'HTTP ' . $status . ': ' . substr((string)$msg, 0, 500);
            error_log('Supabase error (' . $method . ' ' . $path . '): ' . $error);
        }

        return array('status' => $status, 'body' => $decoded, 'raw' => $raw, 'error' => $error);
    }

    /** GET simple a PostgREST */
    public static function rest($method, $table, $body = null, $headers = array(), $query = array())
    {
        return self::request($method, '/rest/v1/' . ltrim($table, '/'), $body, $headers, $query);
    }
}

/**
 * Almacenamiento de archivos binarios en Supabase Storage.
 * Sustituye a Vercel Blob / disco local cuando Supabase está configurado.
 */
class SupabaseStorage
{
    /**
     * Subir un archivo (contenido en memoria) a un bucket.
     *
     * @param string $pathname  Ruta dentro del bucket, ej: galeria/foto.jpg
     * @param string $content   Contenido binario
     * @param string $contentType MIME type
     * @return array{success:bool, url:?string, pathname:?string, error:?string}
     */
    public static function upload($pathname, $content, $contentType = 'application/octet-stream')
    {
        $bucket = Supabase::bucket();
        $pathname = ltrim($pathname, '/');

        $res = Supabase::request(
            'POST',
            '/storage/v1/object/' . rawurlencode($bucket) . '/' . str_replace('%2F', '/', rawurlencode($pathname)),
            $content,
            array(
                'Content-Type: ' . $contentType,
                'x-upsert: true',
            )
        );

        if ($res['status'] >= 400 || $res['status'] === 0) {
            return array('success' => false, 'url' => null, 'pathname' => null, 'error' => $res['error'] ?? 'Error al subir');
        }

        return array(
            'success' => true,
            'url' => self::publicUrl($pathname),
            'pathname' => $pathname,
            'error' => null,
        );
    }

    /** URL pública de un objeto del bucket */
    public static function publicUrl($pathname)
    {
        return Supabase::url() . '/storage/v1/object/public/' . rawurlencode(Supabase::bucket())
            . '/' . str_replace('%2F', '/', rawurlencode(ltrim($pathname, '/')));
    }

    /**
     * Eliminar un archivo del bucket.
     * @return array{success:bool, error:?string}
     */
    public static function delete($pathname)
    {
        $bucket = Supabase::bucket();
        $pathname = ltrim($pathname, '/');

        // API oficial de borrado múltiple
        $res = Supabase::request('POST', '/storage/v1/object/delete', array(
            'prefixes' => array($pathname),
        ));

        if ($res['status'] >= 400 || $res['status'] === 0) {
            // Fallback: DELETE directo sobre el objeto
            $res2 = Supabase::request(
                'DELETE',
                '/storage/v1/object/' . rawurlencode($bucket) . '/' . str_replace('%2F', '/', rawurlencode($pathname))
            );
            if ($res2['status'] >= 400 || $res2['status'] === 0) {
                return array('success' => false, 'error' => $res2['error'] ?? $res['error'] ?? 'Error al eliminar');
            }
        }

        return array('success' => true, 'error' => null);
    }
}
