<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Programación Docente';
global $repository;
$items = $repository ? $repository->read('programacion_docente') : array();
if (!is_array($items)) { $items = array(); }

$seleccion = null;
$seleccionIndex = null;
if (isset($_GET['i']) && $_GET['i'] !== '' && is_numeric($_GET['i'])) {
    $idx = (int)$_GET['i'];
    if (isset($items[$idx]) && is_array($items[$idx])) { $seleccion = $items[$idx]; $seleccionIndex = $idx; }
}
if ($seleccion === null && isset($_GET['profesor'])) {
    $nombre = trim((string)$_GET['profesor']);
    foreach ($items as $idx => $it) {
        if (is_array($it) && isset($it['profesor']) && strcasecmp(trim((string)$it['profesor']), $nombre) === 0) {
            $seleccion = $it; $seleccionIndex = $idx; break;
        }
    }
}

$pdfUrl = '';
if ($seleccion) {
    $pdf = isset($seleccion['archivo']) ? trim((string)$seleccion['archivo']) : '';
    $pdfUrl = archivo_url($pdf, 'documentos');
    if ($pdfUrl === '' && $pdf !== '' && strpos($pdf, '{{') === false) { $pdfUrl = $pdf; }
}
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Accesos directos</p>
        <h1>Programación Docente</h1>
        <p class="pagina-intro">Selecciona un docente para consultar su planificación académica del período.</p>

        <div class="pagina-grid" style="grid-template-columns:minmax(0,320px) minmax(0,1fr); align-items:start;">
            <div class="pagina-card">
                <h2>Docentes</h2>
                <?php if (empty($items)): ?>
                    <p>No hay planificaciones publicadas por el momento.</p>
                <?php else: ?>
                    <ul style="list-style:none; padding:0; margin:0;">
                        <?php foreach ($items as $idx => $it): if (!is_array($it)) continue; ?>
                            <?php $activo = ($seleccionIndex === $idx); ?>
                            <li style="margin-bottom:10px;">
                                <a href="programacion-docente.php?i=<?php echo $idx; ?>" style="display:block; padding:12px 14px; border-radius:10px; text-decoration:none; font-weight:700; border:1px solid rgba(10,31,51,0.12); <?php echo $activo ? 'background:var(--azul-profundo); color:#fff;' : 'background:#f7f9fb; color:var(--azul-profundo);'; ?>">
                                    <?php echo h(isset($it['profesor']) ? $it['profesor'] : 'Docente'); ?>
                                    <?php if (!empty($it['titulo'])): ?><span style="display:block; font-weight:400; font-size:0.85rem; opacity:0.9;"><?php echo h($it['titulo']); ?></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div>
                <?php if ($seleccion && $pdfUrl !== ''): ?>
                    <div class="pagina-card" style="margin-bottom:18px;">
                        <h2 style="margin-bottom:6px;"><?php echo h(isset($seleccion['profesor']) ? $seleccion['profesor'] : 'Docente'); ?></h2>
                        <?php if (!empty($seleccion['titulo'])): ?><p class="pagina-meta" style="margin-top:0;"><?php echo h($seleccion['titulo']); ?></p><?php endif; ?>
                        <a class="btn-cta" href="<?php echo h($pdfUrl); ?>" target="_blank" rel="noopener noreferrer">Abrir / Descargar PDF</a>
                    </div>
                    <div style="border:1px solid rgba(10,31,51,0.12); border-radius:14px; overflow:hidden; background:#fff;">
                        <iframe src="<?php echo h($pdfUrl); ?>" title="Planificación docente" style="width:100%; min-height:70vh; border:0;" loading="lazy"></iframe>
                    </div>
                <?php elseif ($seleccion): ?>
                    <div class="pagina-vacio">Este docente no tiene un PDF disponible en este momento.</div>
                <?php else: ?>
                    <div class="pagina-vacio">Selecciona un docente en el menú para ver su planificación.</div>
                <?php endif; ?>
            </div>
        </div>

        <a class="btn-volver" href="index.php" style="margin-top:24px;">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
