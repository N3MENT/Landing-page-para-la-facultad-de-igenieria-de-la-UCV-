<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Normativas TEG';
$pdf = isset($CONTENIDO['TEG_NORMATIVA_PDF_URL']) ? trim((string)$CONTENIDO['TEG_NORMATIVA_PDF_URL']) : '';
$pdfUrl = archivo_url($pdf, 'documentos');
if ($pdfUrl === '' && $pdf !== '' && strpos($pdf, '{{') === false) { $pdfUrl = $pdf; }
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Accesos directos</p>
        <h1>Normativas del Trabajo Especial de Grado</h1>
        <p class="pagina-intro">Consulta el documento oficial con las normativas y lineamientos del Trabajo Especial de Grado de la Escuela de Ingeniería Mecánica.</p>

        <?php if ($pdfUrl !== ''): ?>
            <div class="pagina-card" style="margin-bottom: 20px;">
                <p style="margin:0 0 14px;">Documento disponible en formato PDF.</p>
                <a class="btn-cta" href="<?php echo h($pdfUrl); ?>" target="_blank" rel="noopener noreferrer">Abrir / Descargar PDF</a>
            </div>
            <div style="border:1px solid rgba(10,31,51,0.12); border-radius:14px; overflow:hidden; background:#fff;">
                <iframe src="<?php echo h($pdfUrl); ?>" title="Normativas TEG" style="width:100%; min-height:75vh; border:0;" loading="lazy"></iframe>
            </div>
        <?php else: ?>
            <div class="pagina-vacio">El documento de normativas TEG aún no ha sido publicado. Cuando esté disponible, podrás consultarlo aquí.</div>
        <?php endif; ?>

        <p style="margin-top:24px;">
            <a class="btn-volver" href="comisiones-tramites.php#teg">Ir a trámites TEG</a>
            <a class="btn-volver" href="index.php">Volver al inicio</a>
        </p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
