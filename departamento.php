<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$slug = isset($_GET['dep']) ? trim((string)$_GET['dep']) : '';
$departamentos = class_exists('ModulosMap') ? ModulosMap::lista('departamentos') : array();
$departamento = null;
$opciones = array();
foreach ($departamentos as $dep) {
    if (!is_array($dep)) { continue; }
    $nombre = isset($dep['nombre']) ? trim((string)$dep['nombre']) : '';
    if ($nombre === '' || strpos($nombre, '{{') !== false) { continue; }
    $depSlug = slug_texto($nombre);
    if (isset($dep['activo']) && (string)$dep['activo'] === '0') { continue; }
    $opciones[] = array('nombre' => $nombre, 'slug' => $depSlug, 'dep' => $dep);
    if ($departamento === null && ($slug !== '' && ($depSlug === $slug || strcasecmp($nombre, $slug) === 0))) {
        $departamento = $dep;
    }
}

$tituloPagina = $departamento !== null && isset($departamento['nombre']) ? $departamento['nombre'] : 'Departamentos';
if ($departamento === null && $slug !== '') { http_response_code(404); }

$nombre = $departamento !== null && isset($departamento['nombre']) ? trim((string)$departamento['nombre']) : '';
$descripcion = $departamento !== null && isset($departamento['descripcion']) ? trim((string)$departamento['descripcion']) : '';
$imagen = $departamento !== null && isset($departamento['imagen']) ? trim((string)$departamento['imagen']) : '';
$imgUrl = archivo_url($imagen, 'departamentos');
if ($imgUrl === '' && $imagen !== '' && strpos($imagen, '{{') === false) { $imgUrl = $imagen; }
$enlace = $departamento !== null && isset($departamento['enlace']) ? destino_url($departamento['enlace'], '', array('#', '#contacto')) : '';
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Departamentos</p>

        <?php if ($departamento === null): ?>
            <h1>Departamentos</h1>
            <p class="pagina-intro">Selecciona un departamento para conocer sus áreas de formación e investigación.</p>
            <?php if (empty($opciones)): ?>
                <div class="pagina-vacio">Próximamente se publicará la información de los departamentos.</div>
            <?php else: ?>
                <div class="pagina-grid">
                    <?php foreach ($opciones as $op): ?>
                        <article class="pagina-card">
                            <h2><?php echo h($op['nombre']); ?></h2>
                            <a href="departamento.php?dep=<?php echo h($op['slug']); ?>">Explorar departamento</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <h1><?php echo h($nombre); ?></h1>

            <?php if ($imgUrl !== ''): ?>
                <img class="pagina-detalle-imagen" src="<?php echo h($imgUrl); ?>" alt="<?php echo h($nombre); ?>" loading="lazy" width="1200" height="675">
            <?php else: ?>
                <div class="pagina-detalle-placeholder">[Imagen del departamento]</div>
            <?php endif; ?>

            <p class="pagina-intro" style="margin-top: 26px;"><?php echo h($descripcion !== '' ? $descripcion : 'Este departamento forma parte de la Escuela de Ingeniería Mecánica UCV.'); ?></p>

            <a class="btn-cta" href="pregrado.php">Consultar pensum y horarios</a>
            <?php if ($enlace !== '' && $enlace !== 'departamento.php?dep=' . rawurlencode($slug)): ?>
                <a class="btn-volver" href="<?php echo h($enlace); ?>"<?php echo preg_match('#^https?://#i', $enlace) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>Sitio del departamento</a>
            <?php endif; ?>
            <a class="btn-volver" href="comisiones-tramites.php#contacto">Contactar</a>
        <?php endif; ?>

        <p style="margin-top: 28px;"><a href="index.php#departamentos">← Volver a los departamentos del inicio</a></p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
