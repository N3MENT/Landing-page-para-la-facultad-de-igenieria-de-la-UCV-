<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo 5: Editorial Noticias y Novedades -->
<section id="noticias" class="noticias">
    <div class="noticias-encabezado">
        <h2 class="titulo-seccion">Cartelera Informativa</h2>
        <p class="noticias-subtitulo">Noticias y avisos vigentes de la Escuela de Ingeniería Mecánica.</p>
    </div>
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
    <div class="noticias-acciones">
        <a class="btn-noticias-todas" href="<?php echo h(isset($CONTENIDO['CTA_MAS_NOTICIAS_URL']) && $CONTENIDO['CTA_MAS_NOTICIAS_URL'] !== '' && strpos($CONTENIDO['CTA_MAS_NOTICIAS_URL'], '{{') === false ? $CONTENIDO['CTA_MAS_NOTICIAS_URL'] : '#noticias'); ?>">Ver todas las noticias</a>
    </div>
</section>
<style>
.noticias-encabezado { max-width: 1100px; margin: 0 auto 24px; padding: 0 20px; }
.noticias-subtitulo { margin: -6px 0 0; color: #5a6a7a; }
.noticias-acciones { max-width: 1100px; margin: 28px auto 0; padding: 0 20px; text-align: center; }
.btn-noticias-todas {
    display: inline-block;
    padding: 12px 24px;
    border-radius: 8px;
    border: 2px solid var(--azul-profundo);
    color: var(--azul-profundo);
    text-decoration: none;
    font-weight: 700;
    background: #fff;
}
.btn-noticias-todas:hover { background: var(--azul-profundo); color: #fff; }
</style>