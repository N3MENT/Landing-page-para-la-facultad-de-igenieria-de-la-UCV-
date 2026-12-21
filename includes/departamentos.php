<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';

$departamentos = class_exists('ModulosMap') ? ModulosMap::lista('departamentos') : array();
if (empty($departamentos)) {
    // Fallback: compatibilidad con el esquema anterior (6 tarjetas nombre+imagen)
    $departamentos = array();
    for ($i = 1; $i <= 4; $i++) {
        global $CONTENIDO;
        $nombre = isset($CONTENIDO['DEPARTAMENTO_NOMBRE_' . $i]) ? $CONTENIDO['DEPARTAMENTO_NOMBRE_' . $i] : '';
        $img = isset($CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $i]) ? $CONTENIDO['DEPARTAMENTO_ARCHIVO_' . $i] : '';
        if ($nombre !== '' || $img !== '') {
            $departamentos[] = array('nombre' => $nombre, 'imagen' => $img, 'descripcion' => '');
        }
    }
}
?>
<!-- Módulo: Departamentos (4 tarjetas con descripción y enlace) -->
<section id="departamentos" class="departamentos">
    <h2 class="titulo-seccion"><?php echo placeholder('DEPARTAMENTOS_TITULO'); ?></h2>
    <div class="grid-departamentos">
        <?php if (empty($departamentos)): ?>
            <?php for ($i = 1; $i <= 4; $i++): ?>
            <article class="dep-card">
                <div class="dep-img">
                    <img data-src="<?php echo placeholder('DEPARTAMENTO_IMG_' . $i); ?>" alt="Departamento <?php echo $i; ?>" class="lazy" width="400" height="300" loading="lazy">
                </div>
                <div class="dep-cuerpo">
                    <h3 class="dep-nombre"><?php echo placeholder('DEPARTAMENTO_NOMBRE_' . $i); ?></h3>
                    <p class="dep-desc"><?php echo placeholder('DEPARTAMENTO_DESC_' . $i); ?></p>
                    <a class="dep-link" href="departamento.php?dep=departamento-<?php echo $i; ?>">Explorar Departamento</a>
                </div>
            </article>
            <?php endfor; ?>
        <?php else: ?>
            <?php $mostrados = 0; foreach ($departamentos as $dep): if (!is_array($dep)) { continue; } ?>
            <?php
                $nombre = isset($dep['nombre']) ? trim((string)$dep['nombre']) : '';
                $descripcion = isset($dep['descripcion']) ? trim((string)$dep['descripcion']) : '';
                $imagen = isset($dep['imagen']) ? trim((string)$dep['imagen']) : '';
                $enlace = isset($dep['enlace']) ? destino_url($dep['enlace'], '', array('#contacto', '#')) : '';
                $slug = slug_texto($nombre);
                if ($enlace === '') {
                    $enlace = 'departamento.php?dep=' . ($slug !== '' ? rawurlencode($slug) : 'departamento');
                }
                $imgUrl = archivo_url($imagen, 'departamentos');
                if ($imgUrl === '' && $imagen !== '') { $imgUrl = $imagen; }
                if ($nombre === '' && $descripcion === '' && $imgUrl === '') { continue; }
                $mostrados++;
            ?>
            <article class="dep-card">
                <div class="dep-img">
                    <?php if ($imgUrl !== ''): ?>
                        <img data-src="<?php echo h($imgUrl); ?>" alt="<?php echo h($nombre); ?>" class="lazy" width="400" height="300" loading="lazy">
                    <?php else: ?>
                        <span class="espacio-img">[Imagen del departamento]</span>
                    <?php endif; ?>
                </div>
                <div class="dep-cuerpo">
                    <h3 class="dep-nombre"><?php echo h($nombre); ?></h3>
                    <?php if ($descripcion !== ''): ?>
                        <p class="dep-desc"><?php echo h($descripcion); ?></p>
                    <?php endif; ?>
                    <a class="dep-link" href="<?php echo h($enlace); ?>">Explorar Departamento</a>
                </div>
            </article>
            <?php endforeach; ?>
            <?php if ($mostrados === 0): ?>
                <p class="dep-vacio">Próximamente se publicará la información de los departamentos.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<style>
.departamentos .grid-departamentos {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    max-width: 1100px;
    margin: 0 auto;
}
.departamentos .dep-card {
    background: #fff;
    border: 1px solid rgba(10,31,51,0.10);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(10,31,51,0.06);
}
.departamentos .dep-img { aspect-ratio: 16 / 9; overflow: hidden; background: rgba(10,31,51,0.06); }
.departamentos .dep-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
.departamentos .dep-cuerpo { padding: 20px; }
.departamentos .dep-nombre { margin: 0 0 10px; color: var(--azul-profundo); font-size: 1.25rem; }
.departamentos .dep-desc { margin: 0 0 16px; color: #4a5a6a; line-height: 1.65; }
.departamentos .dep-link {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 8px;
    background: var(--azul-profundo);
    color: #fff;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.92rem;
}
.departamentos .dep-link:hover { background: var(--azul-claro); color: #fff; }
@media (max-width: 800px) {
    .departamentos .grid-departamentos { grid-template-columns: 1fr; }
}
</style>
