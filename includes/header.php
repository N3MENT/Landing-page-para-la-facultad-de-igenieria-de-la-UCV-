<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/analytics.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo (isset($tituloPagina) && $tituloPagina !== '') ? h($tituloPagina) . ' | ' . placeholder('NOMBRE_INSTITUCION') : placeholder('NOMBRE_INSTITUCION'); ?></title>
    <link rel="stylesheet" href="<?php echo h(BASE_URL); ?>assets/css/style.css">
    <?php
    if (isset($analytics)) {
        echo $analytics->renderGaHead();
        echo $analytics->renderGtmHead();
    }
    ?>
</head>
<body>
<?php
if (isset($analytics)) {
    echo $analytics->renderGtmNoscript();
}
?>

    <!-- Skip Link for Accessibility -->
    <a href="#main-content" class="skip-link">Saltar al contenido principal</a>

    <?php
    $logoIsotipo = isset($CONTENIDO['LOGO_ISOTIPO_URL']) ? $CONTENIDO['LOGO_ISOTIPO_URL'] : '';
    $logoIsotipoValido = ($logoIsotipo !== '' && strpos($logoIsotipo, '{{') === false);
    ?>
    <!-- Barra Superior de Identidad (agradable, espacio para escudo) -->
    <div class="top-bar">
        <a class="top-bar-left" href="index.php" title="Ir a la página principal" aria-label="Ir a la página principal">
            <i class="escudo-icono">
                <?php if ($logoIsotipoValido): ?>
                    <img src="<?php echo h($logoIsotipo); ?>" alt="Logo <?php echo placeholder('NOMBRE_INSTITUCION'); ?>">
                <?php else: ?>
                    <span class="escudo-texto">[ESPACIO_ESCUDO_ISOTIPO]</span>
                <?php endif; ?>
            </i>
            <span><?php echo placeholder('NOMBRE_INSTITUCION'); ?></span>
        </a>
        <span class="sep">|</span>
        <span><?php echo placeholder('ANO_FUNDACION'); ?></span>
        <span class="sep">|</span>
        <span><?php echo placeholder('SIGLA_O_EMBLEMA'); ?></span>
        <span class="sep">|</span>
        <span><?php echo placeholder('LEMA_FACULTAD'); ?></span>
    </div>

    <!-- Escena Hero 100vh -->
    <section class="hero">
        <div class="hero-imagen">
            <?php
            $heroVideo = isset($CONTENIDO['HERO_VIDEO_URL']) ? $CONTENIDO['HERO_VIDEO_URL'] : '';
            $heroImagen = isset($CONTENIDO['HERO_IMAGEN_URL']) ? $CONTENIDO['HERO_IMAGEN_URL'] : '';
            $heroVideoValido = ($heroVideo !== '' && strpos($heroVideo, '{{') === false);
            $heroImagenValida = ($heroImagen !== '' && strpos($heroImagen, '{{') === false);
            if ($heroVideoValido) {
                $extVideo = strtolower(pathinfo($heroVideo, PATHINFO_EXTENSION));
                $mimeVideo = 'video/mp4';
                if ($extVideo === 'webm') { $mimeVideo = 'video/webm'; }
                elseif ($extVideo === 'ogg' || $extVideo === 'ogv') { $mimeVideo = 'video/ogg'; }
                echo '<video autoplay muted loop playsinline' . ($heroImagenValida ? ' poster="' . h($heroImagen) . '"' : '') . '>';
                echo '<source src="' . h($heroVideo) . '" type="' . $mimeVideo . '">';
                echo '</video>';
            } else {
                echo '<img src="' . h($heroImagen) . '" alt="[ESPACIO_IMAGEN_HERO]" loading="lazy" width="1920" height="1080">';
            }
            ?>
            <div class="velo"></div>
        </div>
        <div class="hero-contenido">
            <div class="escudo texto-animado" id="escudoHero">
                <?php if ($logoIsotipoValido): ?>
                    <img src="<?php echo h($logoIsotipo); ?>" alt="Logo <?php echo placeholder('NOMBRE_INSTITUCION'); ?>">
                <?php else: ?>
                    [ESPACIO_ESCUDO_ISOTIPO]
                <?php endif; ?>
            </div>
            <h1 class="texto-animado"><?php echo placeholder('TITULO_FACULTAD'); ?></h1>
            <h2 class="texto-animado"><?php echo placeholder('SUBTITULO_HERO'); ?></h2>
        </div>
    </section>

    <!-- Botón flotante Centro de Estudiantes (a la izquierda del de Investigación) -->
    <a href="centro-de-estudiantes.php" class="btn-centro-estudiantes-flotante" title="Centro de Estudiantes">Centro de Estudiantes</a>

    <!-- Botón flotante Investigación (junto al de Biblioteca) -->
    <a href="investigacion.php" class="btn-investigacion-flotante" title="Área de Investigación">Investigación</a>

    <!-- Botón flotante Biblioteca (a la izquierda del menú ☰) -->
    <a href="biblioteca.php" class="btn-biblioteca-flotante" title="Biblioteca">Biblioteca</a>

    <!-- Botón flotante Menú (☰) -->
    <a href="#" id="btnScrollMenu" class="btn-scroll-menu" title="Menú" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="drawerMenu" data-drawer-target="drawerMenu">☰</a>

    <!-- Cajones laterales (drawer) -->
    <div class="drawer-overlay" id="drawerOverlay"></div>

    <!-- Drawer del Menú Principal -->
    <div class="drawer" id="drawerMenu" role="dialog" aria-modal="true" aria-labelledby="drawerMenuTitle">
        <button class="cerrar-drawer" id="cerrarDrawerMenu" aria-label="Cerrar menú">×</button>
        <h3 id="drawerMenuTitle">Menú</h3>

        <!-- Buscador AJAX en el drawer -->
        <div class="buscador-drawer" style="margin: 20px 0; padding-bottom: 20px; border-bottom: 1px solid rgba(61,126,166,0.2);">
            <form method="get" action="includes/api_buscar.php" data-ajax="true" id="formBuscadorDrawer" aria-label="Buscador de la facultad">
                <label for="buscadorInput" class="sr-only">Buscar carreras, noticias o áreas</label>
                <input type="text" name="q" id="buscadorInput" placeholder="Buscar..." required>
                <button type="submit" name="buscar">Buscar</button>
            </form>
            <div id="resultadosBuscador" role="region" aria-label="Resultados de búsqueda"></div>
        </div>

        <ul>
            <li><a href="investigacion.php">Investigación</a></li>
            <li><a href="centro-de-estudiantes.php">Centro de Estudiantes</a></li>
            <li><a href="#departamentos">Departamentos</a></li>
            <li><a href="#descubrir">Descubrir</a></li>
            <li><a href="#noticias">Noticias</a></li>
            <li><a href="index.php?tab=eventos#programas">Eventos / Calendario</a></li>
            <li><a href="index.php?tab=catalogo#programas">Pensum / Ficha de Carrera</a></li>
            <li><a href="#entorno">Campus / Entorno</a></li>
        </ul>
    </div>

    <!-- Drawer de Noticias y Eventos -->
    <div class="drawer-noticias">
        <button class="cerrar-drawer" id="cerrarDrawerNoticias" aria-label="Cerrar noticias">×</button>
        <h3>Noticias y Eventos</h3>
        <ul id="listaNoticiasDrawer">
            <?php
            $liderTitulo = isset($CONTENIDO['NOTICIA_LIDER_TITULO']) ? $CONTENIDO['NOTICIA_LIDER_TITULO'] : '';
            $liderFecha = isset($CONTENIDO['NOTICIA_LIDER_FECHA']) ? $CONTENIDO['NOTICIA_LIDER_FECHA'] : '';
            if ($liderTitulo !== '' && $liderTitulo !== '{{NOTICIA_LIDER_TITULO}}') {
                echo '<li><strong>' . h($liderTitulo) . '</strong> - ' . h($liderFecha) . '</li>';
            }
            ?>
        </ul>
    </div>

    <div class="contenido-principal">
        <main id="main-content" role="main">