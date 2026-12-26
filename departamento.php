<?php
/**
 * Compatibilidad con enlaces anteriores: departamento.php?dep=slug
 * Redirige a las nuevas URLs departamentos/ y departamentos/[nombre].
 */
require_once 'config/config.php';
require_once 'includes/functions.php';

$slug = isset($_GET['dep']) ? slug_texto($_GET['dep']) : '';
$destino = $slug !== '' ? ('departamentos/' . rawurlencode($slug)) : 'departamentos.php';

header('Location: ' . $destino, true, 301);
exit;
