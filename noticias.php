<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Noticias y Avisos';
$noticias = noticias_activas();
$categoriaFiltro = isset($_GET['categoria']) ? trim((string)$_GET['categoria']) : '';
if ($categoriaFiltro !== '') {
    $filtradas = array();
    foreach ($noticias as $n) {
        if (isset($n['categoria']) && strcasecmp($n['categoria'], $categoriaFiltro) === 0) {
            $filtradas[] = $n;
        }
    }
    $noticias = $filtradas;
}
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna" id="noticias-todas">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Cartelera informativa</p>
        <h1>Noticias y Avisos</h1>
        <p class="pagina-intro">Consulta las convocatorias, cronogramas y novedades vigentes de la Escuela de Ingeniería Mecánica UCV.</p>
        <?php if ($categoriaFiltro !== ''): ?>
            <p class="pagina-meta">Filtrado por: <?php echo h($categoriaFiltro); ?> · <a href="noticias.php">Ver todas</a></p>
        <?php endif; ?>

        <?php if (empty($noticias)): ?>
            <div class="pagina-vacio">Próximamente se publicarán nuevas noticias y avisos.</div>
        <?php else: ?>
            <?php foreach ($noticias as $noticia): ?>
                <article class="pagina-noticia">
                    <div class="pagina-noticia-media">
                        <?php if ($noticia['imagen'] !== ''): ?>
                            <img src="<?php echo h($noticia['imagen']); ?>" alt="<?php echo h($noticia['titulo']); ?>" loading="lazy" width="400" height="300">
                        <?php else: ?>
                            <span class="espacio-img">[ESPACIO_IMAGEN_NOTICIA]</span>
                        <?php endif; ?>
                    </div>
                    <div class="pagina-noticia-cuerpo">
                        <span class="pagina-meta"><?php echo h($noticia['categoria'] !== '' ? $noticia['categoria'] . ' · ' : '') . h($noticia['fecha']); ?></span>
                        <h2><a href="<?php echo h($noticia['destino']); ?>"><?php echo h($noticia['titulo']); ?></a></h2>
                        <p><?php echo h($noticia['resumen']); ?></p>
                        <a class="btn-volver" href="<?php echo h($noticia['destino']); ?>">Leer más</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <a class="btn-volver" href="index.php#noticias">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
