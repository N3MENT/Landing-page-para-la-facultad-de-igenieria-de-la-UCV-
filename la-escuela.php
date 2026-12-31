<?php
// Evitar caché: los cambios del panel se ven al recargar
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

function escuela_valor($clave, $defecto = '') {
    global $CONTENIDO;
    if (isset($CONTENIDO[$clave])) {
        $valor = (string)$CONTENIDO[$clave];
        if ($valor !== '' && strpos($valor, '{{') === false) {
            return $valor;
        }
    }
    return $defecto;
}

$tituloPagina = escuela_valor('ESCUELA_TITULO', 'Nuestra Escuela');
$subtitulo = escuela_valor('ESCUELA_SUBTITULO', 'Tradición, excelencia académica e innovación en Ingeniería Mecánica desde la Universidad Central de Venezuela.');
$historiaImagen = escuela_valor('ESCUELA_HISTORIA_IMAGEN', '');
$organigramaImagen = escuela_valor('ESCUELA_ORGANIGRAMA_IMAGEN', '');
$directorFoto = escuela_valor('ESCUELA_DIRECTOR_FOTO', '');
?>
<?php include 'includes/header.php'; ?>

<div class="escuela-pagina">

    <section class="escuela-hero">
        <span class="inv-eyebrow">Identidad Institucional</span>
        <h1><?php echo h($tituloPagina); ?></h1>
        <p><?php echo h($subtitulo); ?></p>
        <nav class="inv-navegacion" aria-label="Secciones de La Escuela">
            <a href="#escuela-historia">Reseña Histórica</a>
            <a href="#escuela-mvv">Misión, Visión y Objetivos</a>
            <a href="#escuela-autoridades">Autoridades</a>
            <a href="#escuela-organigrama">Organigrama y Contactos</a>
        </nav>
    </section>

    <!-- Reseña Histórica -->
    <section class="escuela-seccion" id="escuela-historia">
        <div class="escuela-wrap">
            <h2 class="titulo-seccion"><?php echo h(escuela_valor('ESCUELA_HISTORIA_TITULO', 'Reseña Histórica')); ?></h2>
            <div class="escuela-historia">
                <div class="escuela-historia-texto">
                    <?php foreach (array('ESCUELA_HISTORIA_TEXTO_1', 'ESCUELA_HISTORIA_TEXTO_2', 'ESCUELA_HISTORIA_TEXTO_3') as $k): ?>
                        <?php $p = escuela_valor($k, ''); if ($p !== ''): ?>
                            <p><?php echo nl2br(h($p)); ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <div class="escuela-historia-media">
                    <?php $imgHist = archivo_url($historiaImagen, 'general'); ?>
                    <?php if ($imgHist !== ''): ?>
                        <img src="<?php echo h($imgHist); ?>" alt="Historia de la Escuela de Ingeniería Mecánica UCV" class="escuela-foto">
                    <?php else: ?>
                        <div class="escuela-foto-placeholder">
                            <span class="escuela-foto-icono">🏛️</span>
                            <p>Fotografía emblemática del edificio de la Escuela o placa fundacional</p>
                            <small>Puedes cargar esta imagen desde el panel de administración.</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Misión, Visión y Objetivos -->
    <section class="escuela-seccion escuela-seccion--blanca" id="escuela-mvv">
        <div class="escuela-wrap">
            <h2 class="titulo-seccion">Misión, Visión y Objetivos</h2>
            <div class="escuela-mvv-grid">
                <article class="escuela-card">
                    <div class="escuela-card-icono">🎯</div>
                    <h3><?php echo h(escuela_valor('ESCUELA_MISION_TITULO', 'Misión')); ?></h3>
                    <p><?php echo nl2br(h(escuela_valor('ESCUELA_MISION', ''))); ?></p>
                </article>
                <article class="escuela-card">
                    <div class="escuela-card-icono">🔭</div>
                    <h3><?php echo h(escuela_valor('ESCUELA_VISION_TITULO', 'Visión')); ?></h3>
                    <p><?php echo nl2br(h(escuela_valor('ESCUELA_VISION', ''))); ?></p>
                </article>
                <article class="escuela-card escuela-card--objetivos">
                    <div class="escuela-card-icono">📌</div>
                    <h3><?php echo h(escuela_valor('ESCUELA_OBJETIVOS_TITULO', 'Objetivos Institucionales')); ?></h3>
                    <ul class="escuela-lista">
                        <?php foreach (array('ESCUELA_OBJETIVO_1', 'ESCUELA_OBJETIVO_2', 'ESCUELA_OBJETIVO_3') as $k): ?>
                            <?php $obj = escuela_valor($k, ''); if ($obj !== ''): ?>
                                <li><?php echo h($obj); ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    <!-- Autoridades -->
    <section class="escuela-seccion" id="escuela-autoridades">
        <div class="escuela-wrap">
            <h2 class="titulo-seccion"><?php echo h(escuela_valor('ESCUELA_AUTORIDADES_TITULO', 'Autoridades de la Escuela')); ?></h2>
            <p class="subtitulo-seccion"><?php echo h(escuela_valor('ESCUELA_AUTORIDADES_SUBTITULO', '')); ?></p>

            <!-- Dirección -->
            <div class="escuela-bloque-autoridad">
                <h3 class="escuela-subtitulo">Dirección de Escuela</h3>
                <div class="escuela-director">
                    <div class="escuela-director-foto">
                        <?php $fotoDir = archivo_url($directorFoto, 'general'); ?>
                        <?php if ($fotoDir !== ''): ?>
                            <img src="<?php echo h($fotoDir); ?>" alt="Foto del director(a) de la Escuela">
                        <?php else: ?>
                            <div class="escuela-avatar-placeholder" aria-hidden="true">👤</div>
                        <?php endif; ?>
                    </div>
                    <div class="escuela-director-info">
                        <span class="escuela-cargo"><?php echo h(escuela_valor('ESCUELA_DIRECTOR_CARGO', 'Director(a) de Escuela')); ?></span>
                        <h4><?php echo h(escuela_valor('ESCUELA_DIRECTOR_NOMBRE', '')); ?></h4>
                        <p><strong>Correo:</strong> <a href="mailto:<?php echo h(escuela_valor('ESCUELA_DIRECTOR_CORREO', '')); ?>"><?php echo h(escuela_valor('ESCUELA_DIRECTOR_CORREO', '')); ?></a></p>
                        <p><strong>Ubicación:</strong> <?php echo h(escuela_valor('ESCUELA_DIRECTOR_UBICACION', '')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Jefes de Departamento -->
            <div class="escuela-bloque-autoridad">
                <h3 class="escuela-subtitulo">Jefes de Departamento</h3>
                <div class="escuela-autoridades-grid">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <?php
                        $nombre = escuela_valor("ESCUELA_JEFE_{$i}_NOMBRE", '');
                        $cargo = escuela_valor("ESCUELA_JEFE_{$i}_CARGO", '');
                        $correo = escuela_valor("ESCUELA_JEFE_{$i}_CORREO", '');
                        if ($nombre === '' && $cargo === '') { continue; }
                        ?>
                        <article class="escuela-persona-card">
                            <div class="escuela-persona-avatar" aria-hidden="true">👤</div>
                            <div class="escuela-persona-body">
                                <span class="escuela-cargo"><?php echo h($cargo); ?></span>
                                <h4><?php echo h($nombre); ?></h4>
                                <?php if ($correo !== ''): ?>
                                    <p class="escuela-correo"><a href="mailto:<?php echo h($correo); ?>"><?php echo h($correo); ?></a></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Coordinadores -->
            <div class="escuela-bloque-autoridad">
                <h3 class="escuela-subtitulo">Coordinadores de Área</h3>
                <div class="escuela-autoridades-grid">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <?php
                        $nombre = escuela_valor("ESCUELA_COORD_{$i}_NOMBRE", '');
                        $cargo = escuela_valor("ESCUELA_COORD_{$i}_CARGO", '');
                        $correo = escuela_valor("ESCUELA_COORD_{$i}_CORREO", '');
                        if ($nombre === '' && $cargo === '') { continue; }
                        ?>
                        <article class="escuela-persona-card">
                            <div class="escuela-persona-avatar" aria-hidden="true">👤</div>
                            <div class="escuela-persona-body">
                                <span class="escuela-cargo"><?php echo h($cargo); ?></span>
                                <h4><?php echo h($nombre); ?></h4>
                                <?php if ($correo !== ''): ?>
                                    <p class="escuela-correo"><a href="mailto:<?php echo h($correo); ?>"><?php echo h($correo); ?></a></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Organigrama y Directorio -->
    <section class="escuela-seccion escuela-seccion--blanca" id="escuela-organigrama">
        <div class="escuela-wrap">
            <h2 class="titulo-seccion"><?php echo h(escuela_valor('ESCUELA_ORGANIGRAMA_TITULO', 'Organigrama y Directorio de Contactos')); ?></h2>
            <div class="escuela-organigrama-grid">
                <div class="escuela-organigrama-media">
                    <h3 class="escuela-subtitulo">Diagrama Organizativo</h3>
                    <?php $imgOrg = archivo_url($organigramaImagen, 'general'); ?>
                    <?php if ($imgOrg !== ''): ?>
                        <img src="<?php echo h($imgOrg); ?>" alt="Organigrama oficial de la Escuela de Ingeniería Mecánica" class="escuela-foto escuela-foto--organigrama">
                    <?php else: ?>
                        <div class="escuela-foto-placeholder escuela-foto-placeholder--organigrama">
                            <span class="escuela-foto-icono">🗂️</span>
                            <p>Imagen SVG o PNG de alta resolución con el organigrama oficial de la Escuela.</p>
                            <small>Cárgalo desde el panel de administración cuando esté disponible.</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="escuela-directorio">
                    <h3 class="escuela-subtitulo"><?php echo h(escuela_valor('ESCUELA_DIRECTORIO_TITULO', 'Directorio Rápido de Oficinas')); ?></h3>
                    <div class="escuela-directorio-lista">
                        <?php for ($i = 1; $i <= 3; $i++): ?>
                            <?php
                            $ofNombre = escuela_valor("ESCUELA_OFICINA_{$i}_NOMBRE", '');
                            $ofCorreo = escuela_valor("ESCUELA_OFICINA_{$i}_CORREO", '');
                            $ofHorario = escuela_valor("ESCUELA_OFICINA_{$i}_HORARIO", '');
                            if ($ofNombre === '') { continue; }
                            ?>
                            <div class="escuela-oficina">
                                <h4><?php echo h($ofNombre); ?></h4>
                                <?php if ($ofCorreo !== ''): ?>
                                    <p><strong>Correo:</strong> <a href="mailto:<?php echo h($ofCorreo); ?>"><?php echo h($ofCorreo); ?></a></p>
                                <?php endif; ?>
                                <?php if ($ofHorario !== ''): ?>
                                    <p><strong>Horario:</strong> <?php echo h($ofHorario); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>

<?php include 'includes/footer.php'; ?>
