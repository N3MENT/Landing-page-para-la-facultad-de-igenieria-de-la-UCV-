<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';

/*
 * Tablón de noticias.
 * Los datos viven en Supabase (tabla public.noticias) y llegan mediante la
 * vista v_modulos_contenido -> ModulosMap::lista('noticias').
 * PHP renderiza TODAS las páginas de 4 noticias (1 líder + 3 secundarias) y
 * el JS solo cambia cuál se ve. Si no hay datos, se conserva el fallback de
 * placeholders del esquema anterior.
 */
$noticias = array();
if (class_exists('ModulosMap')) {
    $lista = ModulosMap::lista('noticias');
    foreach ($lista as $n) {
        if (!is_array($n)) { continue; }
        $titulo = isset($n['titulo']) ? trim((string)$n['titulo']) : '';
        if ($titulo === '' || strpos($titulo, '{{') !== false) { continue; }
        $fecha = isset($n['fecha']) ? trim((string)$n['fecha']) : '';
        if ($fecha !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $fecha)) {
            $ts = strtotime($fecha);
            if ($ts !== false) { $fecha = date('d/m/Y', $ts); }
        }
        $imagen = isset($n['imagen']) ? trim((string)$n['imagen']) : '';
        $imgUrl = function_exists('archivo_url') ? archivo_url($imagen, 'noticias') : '';
        if ($imgUrl === '' && $imagen !== '' && strpos($imagen, '{{') === false) { $imgUrl = $imagen; }
        $item = array(
            'id'        => isset($n['id']) ? trim((string)$n['id']) : '',
            'titulo'    => $titulo,
            'categoria' => isset($n['categoria']) ? trim((string)$n['categoria']) : '',
            'fecha'     => $fecha,
            'resumen'   => isset($n['resumen']) ? trim((string)$n['resumen']) : '',
            'imagen'    => $imgUrl,
            'enlace'    => isset($n['enlace']) ? trim((string)$n['enlace']) : '',
        );
        $item['destino'] = noticia_destino($item);
        $noticias[] = $item;
    }
}

$POR_PAGINA = 4;
$paginas = array_chunk($noticias, $POR_PAGINA);
$totalPaginas = count($paginas);
?>
<!-- Módulo 5: Editorial Noticias y Novedades -->
<section id="noticias" class="noticias">
    <div class="noticias-encabezado">
        <h2 class="titulo-seccion">Cartelera Informativa</h2>
        <p class="noticias-subtitulo">Noticias y avisos vigentes de la Escuela de Ingeniería Mecánica.</p>
    </div>

    <?php if ($totalPaginas === 0): ?>
        <!-- Fallback: placeholders del esquema anterior -->
        <div class="noticia-pagina" data-pagina="0">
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
                <?php for ($i = 2; $i <= 4; $i++): ?>
                <a class="noticia-card" href="noticias.php">
                    <div class="imagen-card">
                        <img data-src="<?php echo placeholder('IMAGEN_NOTICIA_' . $i); ?>" alt="[ESPACIO_IMAGEN_NOTICIA_<?php echo $i; ?>]" class="lazy" width="400" height="300">
                    </div>
                    <div class="info-card">
                        <span class="categoria"><?php echo placeholder('CATEGORIA_NOTICIA_' . $i); ?></span>
                        <h4><?php echo placeholder('TITULO_NOTICIA_' . $i); ?></h4>
                        <span class="fecha"><?php echo placeholder('FECHA_NOTICIA_' . $i); ?></span>
                        <span class="noticia-mas">Leer más ›</span>
                    </div>
                </a>
                <?php endfor; ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($paginas as $numPagina => $grupo): ?>
        <div class="noticia-pagina" data-pagina="<?php echo $numPagina; ?>"<?php echo $numPagina > 0 ? ' style="display:none"' : ''; ?>>
            <?php $primera = true; foreach ($grupo as $noticia): ?>
                <?php if ($primera): ?>
                    <?php $primera = false; ?>
                    <div class="noticia-lider">
                        <div class="imagen-lider">
                            <?php if ($noticia['imagen'] !== ''): ?>
                                <img data-src="<?php echo h($noticia['imagen']); ?>" alt="<?php echo h($noticia['titulo']); ?>" class="lazy" width="800" height="450">
                            <?php else: ?>
                                <span class="espacio-img">[ESPACIO_IMAGEN_NOTICIA]</span>
                            <?php endif; ?>
                        </div>
                        <div class="texto-lider">
                            <h3><a href="<?php echo h($noticia['destino']); ?>"><?php echo h($noticia['titulo']); ?></a></h3>
                            <span class="fecha"><?php echo h($noticia['categoria'] !== '' ? $noticia['categoria'] . ' · ' : '') . h($noticia['fecha']); ?></span>
                            <p><?php echo h($noticia['resumen']); ?></p>
                            <a class="noticia-mas" href="<?php echo h($noticia['destino']); ?>">Leer más ›</a>
                        </div>
                    </div>
                    <div class="noticias-secundarias">
                <?php else: ?>
                    <a class="noticia-card" href="<?php echo h($noticia['destino']); ?>">
                        <div class="imagen-card">
                            <?php if ($noticia['imagen'] !== ''): ?>
                                <img data-src="<?php echo h($noticia['imagen']); ?>" alt="<?php echo h($noticia['titulo']); ?>" class="lazy" width="400" height="300">
                            <?php else: ?>
                                <span class="espacio-img">[ESPACIO_IMAGEN_NOTICIA]</span>
                            <?php endif; ?>
                        </div>
                        <div class="info-card">
                            <span class="categoria"><?php echo h($noticia['categoria']); ?></span>
                            <h4><?php echo h($noticia['titulo']); ?></h4>
                            <span class="fecha"><?php echo h($noticia['fecha']); ?></span>
                            <span class="noticia-mas">Leer más ›</span>
                        </div>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($totalPaginas > 1): ?>
        <div class="noticias-controles" role="group" aria-label="Navegación del tablón de noticias">
            <button type="button" class="btn-noticias-nav btn-noticias-anterior" aria-label="Ver noticias anteriores">&lsaquo; Anteriores</button>
            <span class="noticias-contador" aria-live="polite">1 / <?php echo $totalPaginas; ?></span>
            <button type="button" class="btn-noticias-nav btn-noticias-siguiente" aria-label="Ver siguientes noticias">Siguientes noticias &rsaquo;</button>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="noticias-acciones">
        <a class="btn-noticias-todas" href="<?php echo h(destino_url(isset($CONTENIDO['CTA_MAS_NOTICIAS_URL']) ? $CONTENIDO['CTA_MAS_NOTICIAS_URL'] : '', 'noticias.php', array('#noticias', '#'))); ?>">Ver todas las noticias</a>
    </div>
</section>
<style>
.noticias-encabezado { max-width: 1100px; margin: 0 auto 24px; padding: 0 20px; }
.noticias-subtitulo { margin: -6px 0 0; color: #5a6a7a; }
.noticias-acciones { max-width: 1100px; margin: 28px auto 0; padding: 0 20px; text-align: center; }
.noticia-lider h3 a, .noticia-card { color: inherit; text-decoration: none; }
.noticia-card { display: block; }
.noticia-mas {
    display: inline-block; margin-top: 10px; color: var(--azul-claro);
    font-weight: 700; font-size: 0.9rem;
}
.noticia-card:hover .noticia-mas, .noticia-lider h3 a:hover { text-decoration: underline; }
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

/* Controles del tablón: solo azul profundo / azul claro / blanco */
.noticias-controles {
    max-width: 1100px; margin: 30px auto 0; padding: 0 20px;
    display: flex; align-items: center; justify-content: center; gap: 18px; flex-wrap: wrap;
}
.btn-noticias-nav {
    font: inherit; font-weight: 700; font-size: 0.92rem;
    padding: 11px 20px; border-radius: 8px; cursor: pointer;
    border: 2px solid var(--azul-claro); background: #fff; color: var(--azul-profundo);
    transition: background 0.25s ease, color 0.25s ease, transform 0.25s ease;
}
.btn-noticias-nav:hover { background: var(--azul-profundo); border-color: var(--azul-profundo); color: #fff; transform: translateY(-2px); }
.noticias-contador {
    min-width: 60px; text-align: center; font-weight: 700; color: var(--azul-profundo);
}
.espacio-img {
    display: flex; align-items: center; justify-content: center; width: 100%; min-height: 180px;
    padding: 20px; text-align: center; color: #6a7a8a; font-size: 0.9rem;
}
@media (max-width: 560px) {
    .noticias-controles { gap: 10px; }
    .btn-noticias-nav { padding: 10px 14px; font-size: 0.85rem; }
}
</style>
