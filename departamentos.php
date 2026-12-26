<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';
require_once 'includes/departamentos_data.php';

$tituloPagina = 'Departamentos Académicos';
$paginaBaseHref = (defined('BASE_URL') && BASE_URL !== '') ? rtrim(BASE_URL, '/') . '/' : '/';
$departamentos = departamentos_cargar($repository);
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Estructura académica</p>
        <h1>Departamentos Académicos</h1>
        <p class="pagina-intro">La estructura académica de la Escuela de Ingeniería Mecánica se sustenta en cuatro departamentos especializados que integran la docencia, la investigación y la extensión.</p>

        <div class="dep-vista-grid">
            <?php foreach ($departamentos as $dep): ?>
                <?php
                    $slug = $dep['slug'];
                    $banner = departamento_url_archivo($dep['banner'], 'departamentos');
                    $destino = 'departamentos/' . rawurlencode($slug);
                ?>
                <article class="dep-vista-card">
                    <?php if ($banner !== ''): ?>
                        <div class="dep-vista-media"><img src="<?php echo h($banner); ?>" alt="<?php echo h($dep['nombre_oficial']); ?>" loading="lazy" width="1920" height="600"></div>
                    <?php else: ?>
                        <div class="dep-vista-media dep-vista-media-vacia" aria-hidden="true"><span><?php echo h($dep['nombre']); ?></span></div>
                    <?php endif; ?>
                    <div class="dep-vista-cuerpo">
                        <h2><?php echo h($dep['nombre_oficial']); ?></h2>
                        <p class="dep-vista-desc"><?php echo h($dep['descripcion_corta']); ?></p>
                        <a class="btn-cta dep-vista-boton" href="<?php echo h($destino); ?>">Ver Departamento</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <p style="margin-top: 30px;"><a class="btn-volver" href="index.php">← Volver al inicio</a></p>
    </div>
</section>

<style>
.dep-vista-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-top: 8px; }
.dep-vista-card { background: #fff; border: 1px solid rgba(10,31,51,0.10); border-radius: 14px; overflow: hidden; box-shadow: 0 8px 24px rgba(10,31,51,0.06); display: flex; flex-direction: column; }
.dep-vista-media { height: 170px; background: var(--azul-profundo); overflow: hidden; }
.dep-vista-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
.dep-vista-media-vacia { display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--azul-profundo), var(--azul-claro)); }
.dep-vista-media-vacia span { color: rgba(255,255,255,0.92); font-family: var(--fuente-titulos); font-size: 1.45rem; font-weight: 700; letter-spacing: 0.02em; text-align: center; padding: 16px; }
.dep-vista-cuerpo { padding: 22px 24px 26px; display: flex; flex-direction: column; flex: 1; }
.dep-vista-cuerpo h2 { margin: 0 0 10px; font-size: 1.35rem; }
.dep-vista-desc { margin: 0 0 20px; color: #4a5a6a; line-height: 1.7; flex: 1; }
.dep-vista-boton { display: inline-block; align-self: flex-start; padding: 11px 20px; font-size: 0.94rem; text-decoration: none; }
@media (max-width: 800px) { .dep-vista-grid { grid-template-columns: 1fr; } }
</style>

<?php include 'includes/footer.php'; ?>
