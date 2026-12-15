<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';

if (!function_exists('departamento_src')) {
    function departamento_src($i) {
        global $CONTENIDO;
        $clave = 'DEPARTAMENTO_ARCHIVO_' . $i;
        $archivo = isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
        if ($archivo !== '' && file_exists(dirname(__FILE__) . '/../data/departamentos/' . $archivo)) {
            return h('data/departamentos/' . rawurlencode($archivo));
        }
        return placeholder('DEPARTAMENTO_IMG_' . $i);
    }
}
?>
<!-- Módulo: Departamentos (grilla 3x2 con imagen + nombre) -->
<section id="departamentos" class="departamentos">
    <h2 class="titulo-seccion"><?php echo placeholder('DEPARTAMENTOS_TITULO'); ?></h2>
    <div class="grid-departamentos">
        <?php for ($i = 1; $i <= 6; $i++): ?>
        <div class="dep-card">
            <div class="dep-img">
                <img data-src="<?php echo departamento_src($i); ?>" alt="[ESPACIO_IMAGEN_DEPARTAMENTO_<?php echo $i; ?>]" class="lazy" width="400" height="300" loading="lazy">
            </div>
            <h3 class="dep-nombre"><?php echo placeholder('DEPARTAMENTO_NOMBRE_' . $i); ?></h3>
        </div>
        <?php endfor; ?>
    </div>
</section>
