<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/repository.php';
require_once dirname(__FILE__) . '/functions.php';
// Módulo 8: Buscador de Programas y Áreas Académicas
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$resultados = array();
if ($q !== '') {
    $qLower = strtolower($q);
    // Buscar en carreras
    if (is_array($CARRERAS)) {
        foreach ($CARRERAS as $c) {
            if (strpos(strtolower($c), $qLower) !== false) {
                $resultados[] = array('tipo' => 'Carrera', 'titulo' => $c, 'detalle' => '');
            }
        }
    }
    // Buscar en noticias
    $noticiasClaves = array('NOTICIA_LIDER_TITULO', 'TITULO_NOTICIA_2', 'TITULO_NOTICIA_3', 'TITULO_NOTICIA_4');
    foreach ($noticiasClaves as $k) {
        $v = isset($CONTENIDO[$k]) ? $CONTENIDO[$k] : '';
        if ($v !== '' && $v !== '{{' . $k . '}}' && strpos(strtolower($v), $qLower) !== false) {
            $resultados[] = array('tipo' => 'Noticia', 'titulo' => $v, 'detalle' => '');
        }
    }
    // Buscar en eventos
    $repo = RepositoryFactory::getRepository();
    $eventos = eventos_activos();
    if (is_array($eventos)) {
        foreach ($eventos as $e) {
            $titulo = isset($e['titulo']) ? $e['titulo'] : '';
            $cat = isset($e['categoria']) ? $e['categoria'] : '';
            if (strpos(strtolower($titulo), $qLower) !== false || strpos(strtolower($cat), $qLower) !== false) {
                $resultados[] = array('tipo' => 'Evento', 'titulo' => $titulo, 'detalle' => $cat);
            }
        }
    }
    // Buscar en áreas (lista separada por |)
    $areasLista = isset($CONTENIDO['AREAS_LISTA']) ? $CONTENIDO['AREAS_LISTA'] : '';
    if ($areasLista !== '' && $areasLista !== '{{AREAS_LISTA}}') {
        $areas = explode('|', $areasLista);
        foreach ($areas as $a) {
            $a = trim($a);
            if ($a !== '' && strpos(strtolower($a), $qLower) !== false) {
                $resultados[] = array('tipo' => 'Área', 'titulo' => $a, 'detalle' => '');
            }
        }
    }
}
?>
<!-- Módulo 8: Buscador de Programas y Áreas Académicas (sección eliminada) -->