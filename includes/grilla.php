<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo 4: Grilla 2x2 Acceso Rápido -->
<section id="descubrir" class="grilla">
    <div class="etiqueta"><?php echo placeholder('ETIQUETA_DESCUBRIR'); ?></div>
    <div class="grid-2x2">
        <a class="celda" href="#"><?php echo placeholder('PILAR_1'); ?></a>
        <div class="divisor-v"></div>
        <a class="celda" href="#"><?php echo placeholder('PILAR_2'); ?></a>
        <div class="divisor-h"></div>
        <a class="celda" href="#"><?php echo placeholder('PILAR_3'); ?></a>
        <div class="divisor-v"></div>
        <a class="celda" href="#"><?php echo placeholder('PILAR_4'); ?></a>
    </div>
    <div class="etiquetas-pilares">
        <span><?php echo placeholder('PILAR_1'); ?></span>
        <span><?php echo placeholder('PILAR_2'); ?></span>
        <span><?php echo placeholder('PILAR_3'); ?></span>
        <span><?php echo placeholder('PILAR_4'); ?></span>
    </div>
</section>