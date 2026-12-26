<?php
/**
 * API JSON: Buscador público de carreras, noticias, eventos y áreas
 * Responde en JSON para consumo AJAX (Fetch API) sin recarga de página.
 */
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/repository.php';
require_once dirname(__FILE__) . '/functions.php';
require_once dirname(__FILE__) . '/bootstrap.php';

/**
 * Minúsculas UTF-8 seguras (acentos/ñ) sin depender de ext-mbstring.
 */
function api_buscar_lower($texto) {
    $texto = (string)$texto;
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($texto, 'UTF-8');
    }
    return strtolower($texto);
}

// Solo aceptar peticiones AJAX
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
// Limitar longitud de la consulta
if (function_exists('mb_substr')) {
    $q = mb_substr($q, 0, 100, 'UTF-8');
} else {
    $q = substr($q, 0, 100);
}
$resultados = array();

if ($q !== '') {
    $qLower = api_buscar_lower($q);

    // Buscar en carreras
    if (is_array($CARRERAS)) {
        foreach ($CARRERAS as $c) {
            if (!is_string($c) || $c === '' || strpos($c, '{{') !== false) {
                continue;
            }
            if (strpos(api_buscar_lower($c), $qLower) !== false) {
                $resultados[] = array('tipo' => 'Carrera', 'titulo' => $c, 'detalle' => '');
            }
        }
    }

    // Buscar en noticias
    $noticiasClaves = array('NOTICIA_LIDER_TITULO', 'TITULO_NOTICIA_2', 'TITULO_NOTICIA_3', 'TITULO_NOTICIA_4');
    foreach ($noticiasClaves as $k) {
        $v = isset($CONTENIDO[$k]) ? $CONTENIDO[$k] : '';
        if (is_string($v) && $v !== '' && strpos($v, '{{') === false && strpos(api_buscar_lower($v), $qLower) !== false) {
            $resultados[] = array('tipo' => 'Noticia', 'titulo' => $v, 'detalle' => '');
        }
    }

    // Buscar en eventos
    $repo = RepositoryFactory::getRepository();
    $eventos = eventos_activos();
    if (is_array($eventos)) {
        foreach ($eventos as $e) {
            if (!is_array($e)) {
                continue;
            }
            $titulo = isset($e['titulo']) && is_string($e['titulo']) ? $e['titulo'] : '';
            $cat = isset($e['categoria']) && is_string($e['categoria']) ? $e['categoria'] : '';
            if (($titulo !== '' && strpos(api_buscar_lower($titulo), $qLower) !== false)
                || ($cat !== '' && strpos(api_buscar_lower($cat), $qLower) !== false)) {
                $resultados[] = array('tipo' => 'Evento', 'titulo' => $titulo, 'detalle' => $cat);
            }
        }
    }

    // Buscar en áreas (lista separada por |)
    $areasLista = isset($CONTENIDO['AREAS_LISTA']) && is_string($CONTENIDO['AREAS_LISTA']) ? $CONTENIDO['AREAS_LISTA'] : '';
    if ($areasLista !== '' && strpos($areasLista, '{{') === false) {
        $areas = explode('|', $areasLista);
        foreach ($areas as $a) {
            $a = trim($a);
            if ($a !== '' && strpos(api_buscar_lower($a), $qLower) !== false) {
                $resultados[] = array('tipo' => 'Área', 'titulo' => $a, 'detalle' => '');
            }
        }
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'success' => true,
    'query' => $q,
    'total' => count($resultados),
    'resultados' => $resultados
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
exit;
