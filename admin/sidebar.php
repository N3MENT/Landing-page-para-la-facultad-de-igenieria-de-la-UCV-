<?php
/**
 * Menú lateral compartido del Panel Docente.
 * La página activa se detecta por $paginaActiva o por el nombre del script.
 */
$activa = isset($paginaActiva) ? $paginaActiva : basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
$opciones = array(
    'index.php'                   => 'Dashboard',
    'horarios.php'                => 'Horarios',
    'eventos.php'                 => 'Calendario / Eventos',
    'noticias.php'                => 'Noticias y Avisos',
    'servicios-academicos.php'    => 'Servicios académicos (PDFs)',
    'departamentos.php'           => 'Departamentos (landing)',
    'departamentos-contenido.php' => 'Contenido de Departamentos',
    'textos.php'                  => 'Textos y Contenidos',
    'la-escuela.php'              => 'La Escuela',
    'investigacion.php'           => 'Investigación',
    'centro-estudiantes.php'      => 'Centro de Estudiantes',
    'biblioteca.php'              => 'Biblioteca',
    'galeria.php'                 => 'Reseñas',
    'perfiles.php'                => 'Perfil / Bibliografía',
    'pensum.php'                  => 'Pensum',
    'precios.php'                 => 'Precios',
    'aspirantes.php'              => 'Aspirantes / Contactos',
    '../index.php'                => 'Ver sitio público',
    'credenciales.php'            => 'Cambiar Clave/Usuario',
);
?>
<ul>
    <?php foreach ($opciones as $ruta => $etiqueta): ?>
        <li><a href="<?php echo h($ruta); ?>"<?php echo $activa === $ruta ? ' class="activo"' : ''; ?>><?php echo h($etiqueta); ?></a></li>
    <?php endforeach; ?>
</ul>
