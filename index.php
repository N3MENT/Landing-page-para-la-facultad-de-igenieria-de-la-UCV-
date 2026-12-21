<?php
// Evitar que el navegador sirva una copia cacheada del landing:
// así cada cambio hecho en el panel admin se ve al recargar la página.
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';
?>
<?php include 'includes/header.php'; ?>

<?php include 'includes/grilla.php'; ?>
<?php include 'includes/noticias.php'; ?>
<?php include 'includes/departamentos.php'; ?>
<?php include 'includes/talento.php'; ?>
<?php include 'includes/mvv.php'; ?>
<?php include 'includes/galeria.php'; ?>
<?php include 'includes/perfiles.php'; ?>
<?php include 'includes/buscador.php'; ?>
<?php include 'includes/programas.php'; ?>
<?php include 'includes/entorno.php'; ?>

<?php include 'includes/footer.php'; ?>