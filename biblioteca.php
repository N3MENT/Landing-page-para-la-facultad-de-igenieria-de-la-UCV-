<?php
// Evitar caché: los cambios del panel se ven al recargar
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Biblioteca';
?>
<?php include 'includes/header.php'; ?>

<!-- Biblioteca: página aparte con los libros para los alumnos -->
<section class="biblioteca" id="biblioteca">
    <h2 class="titulo-seccion">Biblioteca</h2>
    <p class="biblioteca-nota">Aquí podrás consultar y leer los libros disponibles para los alumnos de la Escuela de Ingeniería.</p>
    <div id="lista-libros" class="lista-libros">
        <?php
        $libros = class_exists('ModulosMap') ? ModulosMap::lista('biblioteca') : array();
        if (empty($libros)) {
            // Compatibilidad: si aún no se cargó la tabla, usa el valor del panel admin.
            $libroTitulo = isset($CONTENIDO['LIBRO_TITULO_1']) ? $CONTENIDO['LIBRO_TITULO_1'] : '';
            $libroArchivo = isset($CONTENIDO['LIBRO_ARCHIVO_1']) ? $CONTENIDO['LIBRO_ARCHIVO_1'] : '';
            if ($libroTitulo !== '' && strpos($libroTitulo, '{{') === false && $libroArchivo !== '') {
                $libros = array(array(
                    'titulo' => $libroTitulo,
                    'autor' => isset($CONTENIDO['LIBRO_AUTOR_1']) ? $CONTENIDO['LIBRO_AUTOR_1'] : '',
                    'archivo' => $libroArchivo,
                    'descripcion' => isset($CONTENIDO['LIBRO_DESC_1']) ? $CONTENIDO['LIBRO_DESC_1'] : '',
                ));
            }
        }
        $hayLibros = false;
        foreach ($libros as $libro) {
            if (!is_array($libro)) { continue; }
            $titulo = isset($libro['titulo']) ? $libro['titulo'] : '';
            $archivo = isset($libro['archivo']) ? $libro['archivo'] : '';
            $urlLibro = archivo_url($archivo, 'libros');
            if ($urlLibro === '' || $titulo === '') { continue; }
            $hayLibros = true;
            ?>
            <div class="libro-card">
                <div class="libro-info">
                    <h3><?php echo h($titulo); ?></h3>
                    <p><strong>Autor:</strong> <?php echo h(isset($libro['autor']) ? $libro['autor'] : ''); ?></p>
                    <p><?php echo h(isset($libro['descripcion']) ? $libro['descripcion'] : ''); ?></p>
                </div>
                <div class="libro-accion">
                    <?php $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION)); ?>
                    <?php if ($ext === 'pdf'): ?>
                        <iframe src="<?php echo h($urlLibro); ?>" class="libro-preview" title="Vista previa"></iframe>
                    <?php endif; ?>
                    <a href="<?php echo h($urlLibro); ?>" target="_blank" class="btn-guardar" style="padding:10px 20px;text-decoration:none;">Leer libro</a>
                </div>
            </div>
            <?php
        }
        if (!$hayLibros): ?>
            <p class="biblioteca-vacio">Próximamente se cargarán los libros de la biblioteca.</p>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
