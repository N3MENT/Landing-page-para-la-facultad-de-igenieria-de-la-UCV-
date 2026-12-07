<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title><?php echo placeholder('NOMBRE_INSTITUCION'); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>

    <!-- Barra Superior de Identidad (agradable, espacio para escudo) -->
    <div class="top-bar">
        <div class="top-bar-left">
            <i class="escudo-icono">[ESPACIO_ESCUDO_ISOTIPO]</i>
            <span><?php echo placeholder('NOMBRE_INSTITUCION'); ?></span>
        </div>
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
            <img src="<?php echo placeholder('HERO_IMAGEN_URL'); ?>" alt="[ESPACIO_IMAGEN_HERO]">
            <div class="velo"></div>
        </div>
        <div class="hero-contenido">
            <div class="escudo texto-animado" id="escudoHero">
                [ESPACIO_ESCUDO_ISOTIPO]
            </div>
            <h1 class="texto-animado"><?php echo placeholder('TITULO_FACULTAD'); ?></h1>
            <h2 class="texto-animado"><?php echo placeholder('SUBTITULO_HERO'); ?></h2>
        </div>
    </section>

    <!-- Botón flotante Menú (☰) -->
    <a href="#" id="btnScrollMenu" class="btn-scroll-menu" title="Menú">☰</a>

    <!-- Cajones laterales (drawer) -->
    <div class="drawer-overlay" id="drawerOverlay"></div>

    <!-- Drawer del Menú Principal -->
    <div class="drawer" id="drawerMenu">
        <button class="cerrar-drawer" id="cerrarDrawerMenu">×</button>
        <h3>Menú</h3>
        <ul>
            <li><a href="#manifiesto">Manifiesto</a></li>
            <li><a href="#descubrir">Descubrir</a></li>
            <li><a href="#noticias">Noticias</a></li>
            <li><a href="index.php?tab=eventos#programas">Eventos / Calendario</a></li>
            <li><a href="index.php?tab=catalogo#programas">Pensum / Ficha de Carrera</a></li>
            <li><a href="#entorno">Campus / Entorno</a></li>
        </ul>
    </div>

    <!-- Drawer de Noticias y Eventos -->
    <div class="drawer-noticias">
        <button class="cerrar-drawer" id="cerrarDrawerNoticias">×</button>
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
</body>
</html>