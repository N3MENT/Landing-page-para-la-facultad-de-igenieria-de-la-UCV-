<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Pregrado';
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Formación de pregrado</p>
        <h1>Pregrado</h1>
        <p class="pagina-intro">Consulta la ficha de carrera, el pensum de estudios, los horarios y el almanaque académico de la Escuela de Ingeniería Mecánica.</p>
        <a class="btn-cta" href="#programas">Ver programas y horarios</a>
        <a class="btn-volver" href="comisiones-tramites.php#inscripciones">Inscripciones y trámites</a>
    </div>
</section>

<?php include 'includes/programas.php'; ?>

<section class="pagina-interna" style="padding-top: 0;">
    <div class="pagina-contenedor">
        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
