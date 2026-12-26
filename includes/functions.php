<?php
// Funciones auxiliares - PHP 5.2/5.3 compatible

require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/auth.php';

function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function placeholder($clave) {
    global $CONTENIDO;
    if (isset($CONTENIDO[$clave])) {
        return h($CONTENIDO[$clave]);
    }
    return h('{{' . $clave . '}}');
}

function ip_usuario() {
    // En Vercel/proxies, REMOTE_ADDR es el borde: usar la ÚLTIMA IP del
    // X-Forwarded-For (la que agrega el proxy, no la que envía el cliente).
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $partes = array_values(array_filter(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])), 'strlen'));
        if (count($partes) > 0) {
            return $partes[count($partes) - 1];
        }
    }
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

/**
 * URL pública de un archivo guardado en el panel admin.
 * Acepta tres formatos:
 *  - URL completa (Supabase Storage / Vercel Blob / externa) -> tal cual
 *  - "data/sub/archivo.jpg" (ruta local de desarrollo)       -> tal cual
 *  - "archivo.jpg" (legacy: nombre suelto)                   -> data/sub/archivo.jpg si existe
 * Devuelve '' si no hay archivo utilizable.
 */
function archivo_url($valor, $subdir = '') {
    $valor = trim((string)$valor);
    if ($valor === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $valor) || strpos($valor, 'data/') === 0) {
        return $valor;
    }
    $nombre = basename(str_replace('\\', '/', $valor));
    $ruta = DATA_DIR . ($subdir !== '' ? $subdir . '/' : '') . $nombre;
    if (is_file($ruta)) {
        return 'data/' . ($subdir !== '' ? $subdir . '/' : '') . rawurlencode($nombre);
    }
    return '';
}

/**
 * Devuelve un destino seguro: si el valor viene vacío, es un placeholder,
 * usa javascript: o está en la lista de valores obsoletos, se usa $fallback.
 */
function destino_url($url, $fallback = '', $obsoletos = array()) {
    $url = trim((string)$url);
    if ($url === '' || strpos($url, '{{') !== false) {
        return $fallback;
    }
    if (preg_match('/^\s*(javascript|vbscript|data):/i', $url)) {
        return $fallback;
    }
    if (!empty($obsoletos)) {
        foreach ($obsoletos as $obsoleto) {
            if (strcasecmp($url, (string)$obsoleto) === 0) {
                return $fallback;
            }
        }
    }
    return $url;
}

/** Convierte un texto (por ejemplo un nombre de departamento) en slug de URL. */
function slug_texto($texto) {
    $texto = strtolower(trim((string)$texto));
    $texto = str_replace(
        array('á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü'),
        array('a', 'e', 'i', 'o', 'u', 'n', 'u'),
        $texto
    );
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim($texto, '-');
}

/** URL de una noticia: enlace configurado o ficha interna por id/título. */
function noticia_destino($noticia) {
    if (!is_array($noticia)) {
        return 'noticias.php';
    }
    $enlace = isset($noticia['enlace']) ? destino_url($noticia['enlace'], '') : '';
    if ($enlace !== '') {
        return $enlace;
    }
    $id = isset($noticia['id']) ? trim((string)$noticia['id']) : '';
    if ($id !== '') {
        return 'noticia.php?id=' . rawurlencode($id);
    }
    $titulo = isset($noticia['titulo']) ? trim((string)$noticia['titulo']) : '';
    if ($titulo !== '') {
        return 'noticia.php?t=' . rawurlencode($titulo);
    }
    return 'noticias.php';
}

/** Lista normalizada de noticias activas (para páginas del sitio). */
function noticias_activas() {
    $lista = array();
    if (!class_exists('ModulosMap')) {
        return $lista;
    }
    foreach (ModulosMap::lista('noticias') as $n) {
        if (!is_array($n)) { continue; }
        $titulo = isset($n['titulo']) ? trim((string)$n['titulo']) : '';
        if ($titulo === '' || strpos($titulo, '{{') !== false) { continue; }
        if (isset($n['activo']) && (string)$n['activo'] === '0') { continue; }
        $fecha = isset($n['fecha']) ? trim((string)$n['fecha']) : '';
        if ($fecha !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $fecha)) {
            $ts = strtotime($fecha);
            if ($ts !== false) { $fecha = date('d/m/Y', $ts); }
        }
        $imagen = isset($n['imagen']) ? trim((string)$n['imagen']) : '';
        $imgUrl = archivo_url($imagen, 'noticias');
        if ($imgUrl === '' && $imagen !== '' && strpos($imagen, '{{') === false) { $imgUrl = $imagen; }
        $item = array(
            'id'        => isset($n['id']) ? trim((string)$n['id']) : '',
            'titulo'    => $titulo,
            'categoria' => isset($n['categoria']) ? trim((string)$n['categoria']) : '',
            'fecha'     => $fecha,
            'resumen'   => isset($n['resumen']) ? trim((string)$n['resumen']) : '',
            'imagen'    => $imgUrl,
            'enlace'    => isset($n['enlace']) ? destino_url($n['enlace'], '') : '',
        );
        $item['destino'] = noticia_destino($item);
        $lista[] = $item;
    }
    return $lista;
}

/**
 * Sube un archivo validado usando la capa Storage
 * (Supabase Storage / Vercel Blob en producción, disco en desarrollo).
 *
 * @param array   $file                  Elemento de $_FILES
 * @param string  $subdir                Subcarpeta lógica (galeria, pensum, ...)
 * @param array   $extensiones           Lista blanca de extensiones (minúsculas)
 * @param int     $max_bytes             Tamaño máximo en bytes
 * @return array{ok:bool, url:string, error:string}
 */
function subir_archivo_admin($file, $subdir, $extensiones = array(), $max_bytes = 5242880) {
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $err = is_array($file) && isset($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return array('ok' => false, 'url' => '', 'error' => 'El archivo supera el límite permitido.');
        }
        return array('ok' => false, 'url' => '', 'error' => 'No se recibió archivo o la subida falló.');
    }
    if ((int)$file['size'] > (int)$max_bytes) {
        return array('ok' => false, 'url' => '', 'error' => 'El archivo supera el tamaño máximo permitido.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext === '' || ($extensiones && !in_array($ext, $extensiones, true))) {
        return array('ok' => false, 'url' => '', 'error' => 'Extensión de archivo no permitida.');
    }
    // Verificación real de imágenes (evita .php renombrado a .jpg)
    if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'), true)) {
        if (@getimagesize($file['tmp_name']) === false) {
            return array('ok' => false, 'url' => '', 'error' => 'El archivo no es una imagen válida.');
        }
    }
    $tipo = !empty($file['type']) ? $file['type'] : 'application/octet-stream';
    $res = Storage::uploadFile($subdir, $file['tmp_name'], $file['name'], $tipo);
    if (empty($res['success'])) {
        return array('ok' => false, 'url' => '', 'error' => isset($res['error']) ? $res['error'] : 'No se pudo subir el archivo.');
    }
    return array('ok' => true, 'url' => $res['url'], 'error' => '');
}

/**
 * Elimina un archivo guardado (remoto o local). Acepta el valor tal cual
 * como está en config (URL, "data/sub/archivo" o nombre legacy).
 */
function borrar_archivo_admin($valor, $subdir = '') {
    $valor = trim((string)$valor);
    if ($valor === '') {
        return true;
    }
    if (preg_match('#^(https?:)?//#i', $valor) || strpos($valor, 'data/') === 0) {
        $r = Storage::deleteFile($valor);
        return !empty($r['success']);
    }
    $nombre = basename(str_replace('\\', '/', $valor));
    $ruta = DATA_DIR . ($subdir !== '' ? $subdir . '/' : '') . $nombre;
    return (!file_exists($ruta)) || @unlink($ruta);
}

function generarNumeroSolicitud() {
    global $CONTENIDO;
    $prefijo = isset($CONTENIDO['NUMERO_SOLICITUD_PREFIJO']) ? $CONTENIDO['NUMERO_SOLICITUD_PREFIJO'] : 'SOL-';
    return $prefijo . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
}

/**
 * Alias de compatibilidad para código existente
 * Usa las nuevas funciones seguras de auth.php
 */
function csrfToken() {
    return csrf_token();
}

function verificarCsrf($token) {
    return csrf_verify($token);
}

/**
 * Alias de compatibilidad - redirige al nuevo require_admin() de auth.php
 */
function requiereAdmin() {
    require_admin();
}

/**
 * Eventos visibles para el público (excluye los desactivados desde el panel).
 */
function eventos_activos() {
    global $repository;
    if (!$repository) { return array(); }
    $lista = $repository->read('eventos');
    if (!is_array($lista)) { return array(); }
    return array_values(array_filter($lista, function($ev) {
        return is_array($ev) && (!array_key_exists('activo', $ev) || (bool)$ev['activo']);
    }));
}
?>