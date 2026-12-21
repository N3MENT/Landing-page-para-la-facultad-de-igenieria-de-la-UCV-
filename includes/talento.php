<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';

$titulo = isset($CONTENIDO['TALENTO_TITULO']) ? $CONTENIDO['TALENTO_TITULO'] : '';
$texto = isset($CONTENIDO['TALENTO_TEXTO']) ? $CONTENIDO['TALENTO_TEXTO'] : '';
$imagen = isset($CONTENIDO['TALENTO_IMAGEN']) ? $CONTENIDO['TALENTO_IMAGEN'] : '';
$boton = isset($CONTENIDO['TALENTO_BOTON']) ? $CONTENIDO['TALENTO_BOTON'] : '';
$enlace = isset($CONTENIDO['TALENTO_ENLACE']) ? $CONTENIDO['TALENTO_ENLACE'] : '';

if ($titulo === '' || strpos($titulo, '{{') === 0) { $titulo = 'Innovación hecha por estudiantes UCV'; }
if ($texto === '' || strpos($texto, '{{') === 0) { $texto = 'La Escuela de Ingeniería Mecánica impulsa el talento estudiantil a través de agrupaciones y proyectos como Fórmula SAE UCV y ASME, donde los futuros ingenieros diseñan, construyen y compiten con soluciones reales de ingeniería.'; }
if ($boton === '' || strpos($boton, '{{') === 0) { $boton = 'Conoce la Vida Estudiantil'; }
$enlace = destino_url($enlace, 'vida-estudiantil.php', array('#', 'centro-de-estudiantes.php'));
$imgUrl = archivo_url($imagen, 'galeria');
if ($imgUrl === '' && $imagen !== '' && strpos($imagen, '{{') === false) { $imgUrl = $imagen; }
?>
<!-- Módulo 6: Proyección y Talento Estudiantil -->
<section class="talento-estudiantil" id="talento">
    <div class="talento-contenedor">
        <div class="talento-media">
            <?php if ($imgUrl !== ''): ?>
                <img src="<?php echo h($imgUrl); ?>" alt="Talento estudiantil de Ingeniería Mecánica UCV" loading="lazy" width="900" height="600">
            <?php else: ?>
                <div class="talento-placeholder">[Fotografía del monoplaza de Fórmula SAE o equipo estudiantil en competencia]</div>
            <?php endif; ?>
        </div>
        <div class="talento-cuerpo">
            <p class="talento-kicker">Proyección estudiantil</p>
            <h2><?php echo h($titulo); ?></h2>
            <p class="talento-texto"><?php echo h($texto); ?></p>
            <a class="btn-cta" href="<?php echo h($enlace); ?>"><?php echo h($boton); ?></a>
        </div>
    </div>
</section>
<style>
.talento-estudiantil { padding: 64px 20px; background: #f7f9fb; }
.talento-contenedor {
    max-width: 1180px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
    gap: 36px;
    align-items: center;
}
.talento-media img, .talento-placeholder {
    width: 100%;
    min-height: 340px;
    border-radius: 18px;
    display: block;
    object-fit: cover;
    background: rgba(10,31,51,0.08);
}
.talento-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    text-align: center;
    color: #6a7a8a;
    border: 2px dashed rgba(10,31,51,0.18);
}
.talento-kicker {
    margin: 0 0 10px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--azul-claro);
    font-size: 0.85rem;
}
.talento-cuerpo h2 { margin: 0 0 16px; color: var(--azul-profundo); font-size: 2rem; line-height: 1.2; }
.talento-texto { margin: 0 0 24px; color: #4a5a6a; line-height: 1.75; font-size: 1.02rem; }
@media (max-width: 900px) {
    .talento-contenedor { grid-template-columns: 1fr; }
    .talento-media img, .talento-placeholder { min-height: 260px; }
}
</style>
