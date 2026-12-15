<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo 5: Editorial Noticias y Novedades -->
<section id="noticias" class="noticias">
    <div class="noticia-lider">
        <div class="imagen-lider">
            <img data-src="<?php echo placeholder('NOTICIA_LIDER_IMG'); ?>" alt="[ESPACIO_IMAGEN_NOTICIA_LIDER]" class="lazy" width="800" height="450">
        </div>
        <div class="texto-lider">
            <h3><?php echo placeholder('NOTICIA_LIDER_TITULO'); ?></h3>
            <span class="fecha"><?php echo placeholder('NOTICIA_LIDER_FECHA'); ?></span>
            <p><?php echo placeholder('NOTICIA_LIDER_RESUMEN'); ?></p>
        </div>
    </div>
    <div class="noticias-secundarias">
        <div class="noticia-card">
            <div class="imagen-card">
                <img data-src="<?php echo placeholder('IMAGEN_NOTICIA_2'); ?>" alt="[ESPACIO_IMAGEN_NOTICIA_2]" class="lazy" width="400" height="300">
            </div>
            <div class="info-card">
                <span class="categoria"><?php echo placeholder('CATEGORIA_NOTICIA_2'); ?></span>
                <h4><?php echo placeholder('TITULO_NOTICIA_2'); ?></h4>
                <span class="fecha"><?php echo placeholder('FECHA_NOTICIA_2'); ?></span>
            </div>
        </div>
        <div class="noticia-card">
            <div class="imagen-card">
                <img data-src="<?php echo placeholder('IMAGEN_NOTICIA_3'); ?>" alt="[ESPACIO_IMAGEN_NOTICIA_3]" class="lazy" width="400" height="300">
            </div>
            <div class="info-card">
                <span class="categoria"><?php echo placeholder('CATEGORIA_NOTICIA_3'); ?></span>
                <h4><?php echo placeholder('TITULO_NOTICIA_3'); ?></h4>
                <span class="fecha"><?php echo placeholder('FECHA_NOTICIA_3'); ?></span>
            </div>
        </div>
        <div class="noticia-card">
            <div class="imagen-card">
                <img data-src="<?php echo placeholder('IMAGEN_NOTICIA_4'); ?>" alt="[ESPACIO_IMAGEN_NOTICIA_4]" class="lazy" width="400" height="300">
            </div>
            <div class="info-card">
                <span class="categoria"><?php echo placeholder('CATEGORIA_NOTICIA_4'); ?></span>
                <h4><?php echo placeholder('TITULO_NOTICIA_4'); ?></h4>
                <span class="fecha"><?php echo placeholder('FECHA_NOTICIA_4'); ?></span>
            </div>
        </div>
    </div>
</section>