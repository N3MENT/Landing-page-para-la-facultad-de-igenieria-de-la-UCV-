<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Vida Estudiantil';
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Comunidad UCV</p>
        <h1>Vida Estudiantil</h1>
        <p class="pagina-intro">Representación, proyectos, recursos y espacios de encuentro para los estudiantes de la Escuela de Ingeniería Mecánica.</p>

        <div class="pagina-grid">
            <article class="pagina-card">
                <h2>Centro de Estudiantes</h2>
                <p>Representación estudiantil, servicios, junta directiva y canales de comunicación con la Escuela.</p>
                <a href="centro-de-estudiantes.php">Visitar el Centro de Estudiantes</a>
            </article>
            <article class="pagina-card">
                <h2>Proyectos y agrupaciones</h2>
                <p>Iniciativas como Fórmula SAE UCV y ASME, donde los estudiantes aplican la ingeniería en proyectos reales.</p>
                <a href="#talento">Ver talento estudiantil</a>
            </article>
            <article class="pagina-card">
                <h2>Recursos y biblioteca</h2>
                <p>Libros, materiales de apoyo y enlaces institucionales disponibles para la comunidad estudiantil.</p>
                <a href="biblioteca.php">Ir a la Biblioteca</a>
            </article>
        </div>

        <a class="btn-cta" href="noticias.php">Ver convocatorias vigentes</a>
        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/talento.php'; ?>

<section class="pagina-interna" style="padding-top: 0;">
    <div class="pagina-contenedor">
        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
