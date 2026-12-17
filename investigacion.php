<?php
// Evitar caché: los cambios del panel se ven al recargar
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

/**
 * Devuelve un texto de la sección Investigación.
 * Si la clave no existe o aún conserva el formato {{CLAVE}}, devuelve vacío.
 */
function inv_valor($clave) {
    global $CONTENIDO;
    if (isset($CONTENIDO[$clave])) {
        $valor = (string)$CONTENIDO[$clave];
        if (strpos($valor, '{{') === false) {
            return $valor;
        }
    }
    return '';
}

$tituloPagina = 'Investigación';
?>
<?php include 'includes/header.php'; ?>

<!-- Página del área de Investigación -->
<div class="investigacion">

    <section class="inv-hero">
        <?php $invEyebrow = inv_valor('INV_EYEBROW'); if ($invEyebrow !== ''): ?>
            <span class="inv-eyebrow"><?php echo h($invEyebrow); ?></span>
        <?php endif; ?>
        <h1><?php echo h(inv_valor('INV_TITULO')); ?></h1>
        <?php $invIntro = inv_valor('INV_INTRO'); if ($invIntro !== ''): ?>
            <p><?php echo h($invIntro); ?></p>
        <?php endif; ?>
        <nav class="inv-navegacion" aria-label="Secciones de investigación">
            <a href="#inv-direccion">Dirección de Investigación</a>
            <a href="#inv-mision-vision">Misión y Visión</a>
            <a href="#inv-lineas">Líneas de Investigación</a>
            <a href="#inv-politicas">Políticas y Objetivos</a>
        </nav>
    </section>

    <!-- Dirección de Investigación -->
    <section class="inv-seccion" id="inv-direccion">
        <div class="inv-wrap">
            <h2 class="titulo-seccion"><?php echo h(inv_valor('INV_DIRECCION_TITULO')); ?></h2>
            <?php $invDirSub = inv_valor('INV_DIRECCION_SUBTITULO'); if ($invDirSub !== ''): ?>
                <p class="subtitulo-seccion"><?php echo h($invDirSub); ?></p>
            <?php endif; ?>
            <div class="inv-direccion">
                <div class="inv-direccion-titulo">
                    <h3><?php echo h(inv_valor('INV_DIRECCION_LEAD_TITULO')); ?></h3>
                    <span></span>
                    <?php $invDirLead = inv_valor('INV_DIRECCION_LEAD'); if ($invDirLead !== ''): ?>
                        <p class="inv-lead"><?php echo h($invDirLead); ?></p>
                    <?php endif; ?>
                </div>
                <div class="inv-texto">
                    <?php $invDir1 = inv_valor('INV_DIRECCION_TEXTO_1'); if ($invDir1 !== ''): ?>
                        <p><?php echo h($invDir1); ?></p>
                    <?php endif; ?>
                    <?php $invDir2 = inv_valor('INV_DIRECCION_TEXTO_2'); if ($invDir2 !== ''): ?>
                        <p><?php echo h($invDir2); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Misión y Visión -->
    <section class="inv-seccion inv-seccion--blanca" id="inv-mision-vision">
        <div class="inv-wrap">
            <h2 class="titulo-seccion"><?php echo h(inv_valor('INV_MV_TITULO')); ?></h2>
            <?php $invMvSub = inv_valor('INV_MV_SUBTITULO'); if ($invMvSub !== ''): ?>
                <p class="subtitulo-seccion"><?php echo h($invMvSub); ?></p>
            <?php endif; ?>
            <div class="inv-mv-grid">
                <article class="inv-card">
                    <h3><?php echo h(inv_valor('INV_MISION_TITULO')); ?></h3>
                    <p><?php echo h(inv_valor('INV_MISION_TEXTO')); ?></p>
                </article>
                <article class="inv-card">
                    <h3><?php echo h(inv_valor('INV_VISION_TITULO')); ?></h3>
                    <p><?php echo h(inv_valor('INV_VISION_TEXTO')); ?></p>
                </article>
            </div>
        </div>
    </section>

    <!-- Líneas de Investigación -->
    <section class="inv-seccion" id="inv-lineas">
        <div class="inv-wrap">
            <h2 class="titulo-seccion"><?php echo h(inv_valor('INV_LINEAS_TITULO')); ?></h2>
            <?php $invLineasIntro = inv_valor('INV_LINEAS_INTRO'); if ($invLineasIntro !== ''): ?>
                <p class="subtitulo-seccion"><?php echo h($invLineasIntro); ?></p>
            <?php endif; ?>
            <div class="inv-grid-3">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <article class="inv-card inv-card--linea">
                        <h3><?php echo h(inv_valor('INV_LINEA_' . $i . '_TITULO')); ?></h3>
                        <p><?php echo h(inv_valor('INV_LINEA_' . $i . '_TEXTO')); ?></p>
                    </article>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <!-- Políticas y Objetivos -->
    <section class="inv-seccion inv-seccion--blanca" id="inv-politicas">
        <div class="inv-wrap">
            <h2 class="titulo-seccion"><?php echo h(inv_valor('INV_POLITICAS_TITULO')); ?></h2>
            <?php $invPolSub = inv_valor('INV_POLITICAS_SUBTITULO'); if ($invPolSub !== ''): ?>
                <p class="subtitulo-seccion"><?php echo h($invPolSub); ?></p>
            <?php endif; ?>
            <div class="inv-panel">
                <?php $invPolTexto = inv_valor('INV_POLITICAS_TEXTO'); if ($invPolTexto !== ''): ?>
                    <p><?php echo h($invPolTexto); ?></p>
                <?php endif; ?>

                <?php $invObjTitulo = inv_valor('INV_OBJETIVOS_TITULO'); if ($invObjTitulo !== ''): ?>
                    <h3><?php echo h($invObjTitulo); ?></h3>
                <?php endif; ?>
                <ol class="inv-objetivos">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <?php $objetivo = inv_valor('INV_OBJETIVO_' . $i); if ($objetivo !== ''): ?>
                            <li><?php echo h($objetivo); ?></li>
                        <?php endif; ?>
                    <?php endfor; ?>
                </ol>
            </div>
        </div>
    </section>

</div>

<?php include 'includes/footer.php'; ?>
