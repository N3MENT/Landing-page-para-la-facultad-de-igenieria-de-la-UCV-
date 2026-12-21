<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$id = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
$tituloBuscado = isset($_GET['t']) ? trim((string)$_GET['t']) : '';
$noticias = noticias_activas();
$noticia = null;
foreach ($noticias as $n) {
    if ($id !== '' && isset($n['id']) && (string)$n['id'] === $id) { $noticia = $n; break; }
    if ($tituloBuscado !== '' && isset($n['titulo']) && strcasecmp($n['titulo'], $tituloBuscado) === 0) { $noticia = $n; break; }
}

$tituloPagina = $noticia !== null ? $noticia['titulo'] : 'Noticia no encontrada';
if ($noticia === null) { http_response_code(404); }

$enlace = $noticia !== null && isset($noticia['enlace']) ? $noticia['enlace'] : '';
$rutaEnlace = strtok($enlace, '?#');
$esPdf = $rutaEnlace !== false && preg_match('/\.pdf$/i', $rutaEnlace) === 1;
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Cartelera informativa</p>

        <?php if ($noticia === null): ?>
            <h1>Noticia no encontrada</h1>
            <p class="pagina-intro">El aviso que buscas no está disponible o cambió de dirección. Puedes consultar el listado completo de noticias vigentes.</p>
            <a class="btn-cta" href="noticias.php">Ver todas las noticias</a>
        <?php else: ?>
            <h1><?php echo h($noticia['titulo']); ?></h1>
            <p class="pagina-meta"><?php echo h($noticia['categoria'] !== '' ? $noticia['categoria'] . ' · ' : '') . h($noticia['fecha']); ?></p>

            <?php if ($noticia['imagen'] !== ''): ?>
                <img class="pagina-detalle-imagen" src="<?php echo h($noticia['imagen']); ?>" alt="<?php echo h($noticia['titulo']); ?>" loading="lazy" width="1200" height="675">
            <?php else: ?>
                <div class="pagina-detalle-placeholder">[ESPACIO_IMAGEN_NOTICIA]</div>
            <?php endif; ?>

            <p class="pagina-intro" style="margin-top: 26px;"><?php echo h($noticia['resumen']); ?></p>

            <?php if ($enlace !== ''): ?>
                <a class="btn-cta" href="<?php echo h($enlace); ?>"<?php echo preg_match('#^https?://#i', $enlace) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <?php echo $esPdf ? 'Descargar PDF' : 'Más información'; ?>
                </a>
            <?php endif; ?>
            <a class="btn-volver" href="noticias.php">Volver a todas las noticias</a>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
