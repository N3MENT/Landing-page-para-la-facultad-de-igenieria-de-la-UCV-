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
        $libroTitulo = isset($CONTENIDO['LIBRO_TITULO_1']) ? $CONTENIDO['LIBRO_TITULO_1'] : '';
        $libroAutor = isset($CONTENIDO['LIBRO_AUTOR_1']) ? $CONTENIDO['LIBRO_AUTOR_1'] : '';
        $libroArchivo = isset($CONTENIDO['LIBRO_ARCHIVO_1']) ? $CONTENIDO['LIBRO_ARCHIVO_1'] : '';
        $libroDesc = isset($CONTENIDO['LIBRO_DESC_1']) ? $CONTENIDO['LIBRO_DESC_1'] : '';
        $rutaLibro = dirname(__FILE__) . '/' . $libroArchivo;
        $urlLibro = ($libroArchivo !== '' && file_exists($rutaLibro)) ? $libroArchivo : '';
        if ($urlLibro !== '' && $libroTitulo !== ''): ?>
            <div class="libro-card">
                <div class="libro-info">
                    <h3><?php echo h($libroTitulo); ?></h3>
                    <p><strong>Autor:</strong> <?php echo h($libroAutor); ?></p>
                    <p><?php echo h($libroDesc); ?></p>
                </div>
                <div class="libro-accion">
                    <?php $ext = strtolower(pathinfo($libroArchivo, PATHINFO_EXTENSION)); ?>
                    <?php if ($ext === 'pdf'): ?>
                        <iframe src="<?php echo h($urlLibro); ?>" class="libro-preview" title="Vista previa"></iframe>
                    <?php endif; ?>
                    <a href="<?php echo h($urlLibro); ?>" target="_blank" class="btn-guardar" style="padding:10px 20px;text-decoration:none;">Leer libro</a>
                </div>
            </div>
        <?php else: ?>
            <p class="biblioteca-vacio">Próximamente se cargarán los libros de la biblioteca.</p>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
