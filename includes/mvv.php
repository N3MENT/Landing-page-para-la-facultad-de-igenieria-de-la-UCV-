<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo: Misión, Visión y Valores (entre hero y departamentos) -->
<section class="mvv" id="mvv">
    <h2 class="titulo-seccion">Misión, Visión y Valores</h2>
    <div class="mvv-grid">
        <div class="mvv-card">
            <h3>Misión</h3>
            <p><?php echo placeholder('MISION_TEXTO'); ?></p>
        </div>
        <div class="mvv-card">
            <h3>Visión</h3>
            <p><?php echo placeholder('VISION_TEXTO'); ?></p>
        </div>
        <div class="mvv-card">
            <h3>Valores</h3>
            <p><?php echo placeholder('VALORES_TEXTO'); ?></p>
        </div>
    </div>
</section>
