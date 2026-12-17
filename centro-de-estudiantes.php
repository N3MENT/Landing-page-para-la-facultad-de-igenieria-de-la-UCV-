<?php
// Evitar caché: los cambios se ven al recargar
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Centro de Estudiantes';

if (!function_exists('ce_valor')) {
    /**
     * Devuelve el valor guardado de una clave del Centro de Estudiantes.
     * Si está vacío y se indica un valor por defecto, se usa ese valor.
     */
    function ce_valor($clave, $defecto = '') {
        global $CONTENIDO;
        $valor = isset($CONTENIDO[$clave]) ? trim((string)$CONTENIDO[$clave]) : '';
        if ($valor === '' && $defecto !== '') {
            return $defecto;
        }
        return $valor;
    }
}

if (!function_exists('ce_lista')) {
    /**
     * Convierte un texto con saltos de línea o barras verticales en una lista.
     */
    function ce_lista($clave, $defecto = '') {
        $valor = ce_valor($clave, $defecto);
        if ($valor === '') {
            return array();
        }
        $partes = preg_split('/\r\n|\r|\n|\|/', $valor);
        $items = array();
        foreach ($partes as $parte) {
            $parte = trim($parte);
            if ($parte !== '') {
                $items[] = $parte;
            }
        }
        return $items;
    }
}

if (!function_exists('ce_url')) {
    /**
     * Valida enlaces editables desde el panel (anclas, rutas internas, http, mailto).
     */
    function ce_url($url, $defecto = '') {
        $url = trim((string)$url);
        if ($url === '' || strpos($url, '{{') !== false) {
            return $defecto;
        }
        if (preg_match('/^\s*(javascript|vbscript|data):/i', $url)) {
            return $defecto;
        }
        return $url;
    }
}

if (!function_exists('ce_enlace')) {
    function ce_enlace($clave, $defecto = '') {
        return ce_url(ce_valor($clave), $defecto);
    }
}

if (!function_exists('ce_foto')) {
    /**
     * Devuelve la URL pública de una foto de la junta directiva.
     * Acepta una URL externa o el nombre de un archivo subido al panel.
     */
    function ce_foto($clave) {
        global $CONTENIDO;
        $valor = isset($CONTENIDO[$clave]) ? trim((string)$CONTENIDO[$clave]) : '';
        if ($valor === '' || strpos($valor, '{{') !== false) {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $valor) || strpos($valor, 'data/') === 0) {
            return $valor;
        }
        $archivo = basename($valor);
        if ($archivo !== '' && file_exists(dirname(__FILE__) . '/data/centro-estudiantes/' . $archivo)) {
            return 'data/centro-estudiantes/' . rawurlencode($archivo);
        }
        return '';
    }
}

if (!function_exists('ce_iniciales')) {
    /**
     * Genera iniciales legibles cuando el panel no define un texto de avatar.
     */
    function ce_iniciales($nombre, $cargo) {
        $texto = trim((string)$nombre);
        if ($texto === '') {
            $texto = trim((string)$cargo);
        }
        if ($texto === '') {
            return '';
        }
        $palabras = preg_split('/\s+/', $texto);
        $iniciales = '';
        $usadas = 0;
        foreach ($palabras as $palabra) {
            $palabra = trim($palabra);
            if ($palabra === '') {
                continue;
            }
            if (function_exists('mb_substr')) {
                $iniciales .= mb_strtoupper(mb_substr($palabra, 0, 1, 'UTF-8'), 'UTF-8');
            } else {
                $iniciales .= strtoupper(substr($palabra, 0, 1));
            }
            $usadas++;
            if ($usadas >= 2) {
                break;
            }
        }
        return $iniciales;
    }
}

// Datos generales del encabezado
$ceEyebrow = ce_valor('CE_EYEBROW');
$ceTitulo = ce_valor('CE_TITULO', 'Centro de Estudiantes');
$ceIntro = ce_valor('CE_INTRO');

$ceCta1Texto = ce_valor('CE_CTA_1_TEXTO');
$ceCta1Enlace = ce_enlace('CE_CTA_1_ENLACE');
$ceCta2Texto = ce_valor('CE_CTA_2_TEXTO');
$ceCta2Enlace = ce_enlace('CE_CTA_2_ENLACE');

$ceNavegacion = array();
for ($i = 1; $i <= 4; $i++) {
    $navTexto = ce_valor('CE_NAV_' . $i . '_TEXTO');
    $navEnlace = ce_enlace('CE_NAV_' . $i . '_ENLACE');
    if ($navTexto !== '' && $navEnlace !== '') {
        $ceNavegacion[] = array('texto' => $navTexto, 'enlace' => $navEnlace);
    }
}

// Funciones y Servicios
$ceServiciosTitulo = ce_valor('CE_SERVICIOS_TITULO');
$ceServiciosSubtitulo = ce_valor('CE_SERVICIOS_SUBTITULO');
$ceServicios = array();
for ($i = 1; $i <= 3; $i++) {
    $servicio = array(
        'titulo' => ce_valor('CE_SERVICIO_' . $i . '_TITULO'),
        'texto' => ce_valor('CE_SERVICIO_' . $i . '_TEXTO'),
        'items' => ce_lista('CE_SERVICIO_' . $i . '_ITEMS')
    );
    if ($servicio['titulo'] !== '' || $servicio['texto'] !== '' || count($servicio['items']) > 0) {
        $ceServicios[] = $servicio;
    }
}

// Junta Directiva
$ceJuntaTitulo = ce_valor('CE_JUNTA_TITULO');
$ceJuntaSubtitulo = ce_valor('CE_JUNTA_SUBTITULO');
$ceJuntaNota = ce_valor('CE_JUNTA_NOTA');
$ceMiembros = array();
for ($i = 1; $i <= 6; $i++) {
    $miembro = array(
        'cargo' => ce_valor('CE_MIEMBRO_' . $i . '_CARGO'),
        'nombre' => ce_valor('CE_MIEMBRO_' . $i . '_NOMBRE'),
        'periodo' => ce_valor('CE_MIEMBRO_' . $i . '_PERIODO'),
        'foto' => ce_foto('CE_MIEMBRO_' . $i . '_FOTO'),
        'iniciales' => ce_valor('CE_MIEMBRO_' . $i . '_INICIALES')
    );
    if ($miembro['iniciales'] === '') {
        $miembro['iniciales'] = ce_iniciales($miembro['nombre'], $miembro['cargo']);
    }
    if ($miembro['cargo'] !== '' || $miembro['nombre'] !== '' || $miembro['periodo'] !== '' || $miembro['foto'] !== '') {
        $ceMiembros[] = $miembro;
    }
}

// Recursos y Anuncios
$ceRecursosTitulo = ce_valor('CE_RECURSOS_TITULO');
$ceRecursosSubtitulo = ce_valor('CE_RECURSOS_SUBTITULO');
$ceRecursos = array();
for ($i = 1; $i <= 4; $i++) {
    $recurso = array(
        'numero' => $i,
        'tipo' => ce_valor('CE_RECURSO_' . $i . '_TIPO'),
        'titulo' => ce_valor('CE_RECURSO_' . $i . '_TITULO'),
        'texto' => ce_valor('CE_RECURSO_' . $i . '_TEXTO'),
        'enlace' => ce_enlace('CE_RECURSO_' . $i . '_ENLACE'),
        'enlace_texto' => ce_valor('CE_RECURSO_' . $i . '_ENLACE_TEXTO')
    );
    if ($recurso['tipo'] !== '' || $recurso['titulo'] !== '' || $recurso['texto'] !== '' || $recurso['enlace_texto'] !== '') {
        $ceRecursos[] = $recurso;
    }
}

// Contacto y Reportes
$ceContactoTitulo = ce_valor('CE_CONTACTO_TITULO');
$ceContactoSubtitulo = ce_valor('CE_CONTACTO_SUBTITULO');

$ceFormNombreLabel = ce_valor('CE_FORM_NOMBRE_LABEL', 'Nombre y apellido');
$ceFormEmailLabel = ce_valor('CE_FORM_EMAIL_LABEL', 'Correo electrónico');
$ceFormCarreraLabel = ce_valor('CE_FORM_CARRERA_LABEL', 'Carrera / Semestre');
$ceFormCarreraPlaceholder = ce_valor('CE_FORM_CARRERA_PLACEHOLDER');
$ceFormMotivoLabel = ce_valor('CE_FORM_MOTIVO_LABEL', 'Motivo');
$ceFormMotivoOpciones = ce_lista(
    'CE_FORM_MOTIVO_OPCIONES',
    "Consulta académica\nSolicitud de apoyo\nReporte o denuncia\nPropuesta o actividad\nOtro"
);
$ceFormMensajeLabel = ce_valor('CE_FORM_MENSAJE_LABEL', 'Mensaje');
$ceFormMensajePlaceholder = ce_valor('CE_FORM_MENSAJE_PLACEHOLDER');
$ceFormBoton = ce_valor('CE_FORM_BOTON', 'Enviar mensaje');
$ceFormPrivacidad = ce_valor('CE_FORM_PRIVACIDAD');
$ceFormOk = ce_valor('CE_FORM_OK', '¡Gracias por escribirnos! Tu mensaje fue recibido y la junta directiva le dará seguimiento.');

$cePanelTitulo = ce_valor('CE_PANEL_TITULO');
$cePanelTexto = ce_valor('CE_PANEL_TEXTO');
$ceCorreo = ce_valor('CE_CORREO');
$ceCorreoLabel = ce_valor('CE_CORREO_LABEL', 'Correo institucional');
$ceCorreoValido = ($ceCorreo !== '' && filter_var($ceCorreo, FILTER_VALIDATE_EMAIL));
$ceCorreoHref = $ceCorreoValido ? 'mailto:' . $ceCorreo : '';
$ceHorarioLabel = ce_valor('CE_HORARIO_LABEL', 'Horario de atención');
$ceHorario = ce_valor('CE_HORARIO');
$ceUbicacionLabel = ce_valor('CE_UBICACION_LABEL', 'Ubicación');
$ceUbicacion = ce_valor('CE_UBICACION');
$ceInstagram = ce_url(ce_valor('CE_INSTAGRAM'));
$ceX = ce_url(ce_valor('CE_X'));

$cePanelVisible = ($cePanelTitulo !== '' || $cePanelTexto !== '' || $ceCorreo !== ''
    || $ceHorario !== '' || $ceUbicacion !== '' || $ceInstagram !== '' || $ceX !== '');
?>
<?php include 'includes/header.php'; ?>

<!-- Página del Centro de Estudiantes -->
<div class="centro-estudiantes">

    <!-- Hero / Encabezado -->
    <section class="ce-hero">
        <?php if ($ceEyebrow !== ''): ?><span class="ce-eyebrow"><?php echo h($ceEyebrow); ?></span><?php endif; ?>
        <?php if ($ceTitulo !== ''): ?><h1><?php echo h($ceTitulo); ?></h1><?php endif; ?>
        <?php if ($ceIntro !== ''): ?><p><?php echo h($ceIntro); ?></p><?php endif; ?>

        <?php if (($ceCta1Texto !== '' && $ceCta1Enlace !== '') || ($ceCta2Texto !== '' && $ceCta2Enlace !== '')): ?>
        <div class="ce-hero-acciones">
            <?php if ($ceCta1Texto !== '' && $ceCta1Enlace !== ''): ?>
                <a href="<?php echo h($ceCta1Enlace); ?>" class="ce-btn-primario"><?php echo h($ceCta1Texto); ?></a>
            <?php endif; ?>
            <?php if ($ceCta2Texto !== '' && $ceCta2Enlace !== ''): ?>
                <a href="<?php echo h($ceCta2Enlace); ?>" class="ce-btn-secundario"><?php echo h($ceCta2Texto); ?></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (count($ceNavegacion) > 0): ?>
        <nav class="ce-navegacion" aria-label="Secciones del Centro de Estudiantes">
            <?php foreach ($ceNavegacion as $nav): ?>
                <a href="<?php echo h($nav['enlace']); ?>"><?php echo h($nav['texto']); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </section>

    <!-- Funciones y Servicios -->
    <?php if ($ceServiciosTitulo !== '' || $ceServiciosSubtitulo !== '' || count($ceServicios) > 0): ?>
    <section class="ce-seccion" id="ce-servicios">
        <div class="ce-wrap">
            <?php if ($ceServiciosTitulo !== ''): ?><h2 class="titulo-seccion"><?php echo h($ceServiciosTitulo); ?></h2><?php endif; ?>
            <?php if ($ceServiciosSubtitulo !== ''): ?><p class="subtitulo-seccion"><?php echo h($ceServiciosSubtitulo); ?></p><?php endif; ?>

            <div class="ce-grid-3">
                <?php foreach ($ceServicios as $servicio): ?>
                <article class="ce-servicio">
                    <div class="ce-servicio-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <?php if ($servicio['titulo'] !== ''): ?><h3><?php echo h($servicio['titulo']); ?></h3><?php endif; ?>
                    <?php if ($servicio['texto'] !== ''): ?><p><?php echo h($servicio['texto']); ?></p><?php endif; ?>
                    <?php if (count($servicio['items']) > 0): ?>
                    <ul>
                        <?php foreach ($servicio['items'] as $item): ?>
                            <li><?php echo h($item); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Junta Directiva -->
    <?php if ($ceJuntaTitulo !== '' || $ceJuntaSubtitulo !== '' || count($ceMiembros) > 0 || $ceJuntaNota !== ''): ?>
    <section class="ce-seccion ce-seccion--blanca" id="ce-junta">
        <div class="ce-wrap">
            <?php if ($ceJuntaTitulo !== ''): ?><h2 class="titulo-seccion"><?php echo h($ceJuntaTitulo); ?></h2><?php endif; ?>
            <?php if ($ceJuntaSubtitulo !== ''): ?><p class="subtitulo-seccion"><?php echo h($ceJuntaSubtitulo); ?></p><?php endif; ?>

            <?php if (count($ceMiembros) > 0): ?>
            <div class="ce-junta-grid">
                <?php foreach ($ceMiembros as $miembro): ?>
                <article class="ce-miembro">
                    <?php if ($miembro['foto'] !== ''): ?>
                        <img class="ce-avatar ce-avatar--foto" src="<?php echo h($miembro['foto']); ?>" alt="<?php echo h($miembro['nombre'] !== '' ? $miembro['nombre'] : $miembro['cargo']); ?>" width="92" height="92" loading="lazy">
                    <?php else: ?>
                        <div class="ce-avatar" aria-hidden="true">
                            <?php if ($miembro['iniciales'] !== ''): ?>
                                <?php echo h($miembro['iniciales']); ?>
                            <?php else: ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($miembro['cargo'] !== ''): ?><span class="ce-cargo"><?php echo h($miembro['cargo']); ?></span><?php endif; ?>
                    <?php if ($miembro['nombre'] !== ''): ?><h3><?php echo h($miembro['nombre']); ?></h3><?php endif; ?>
                    <?php if ($miembro['periodo'] !== ''): ?><span class="ce-periodo"><?php echo h($miembro['periodo']); ?></span><?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($ceJuntaNota !== ''): ?><p class="ce-nota"><?php echo h($ceJuntaNota); ?></p><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recursos y Anuncios -->
    <?php if ($ceRecursosTitulo !== '' || $ceRecursosSubtitulo !== '' || count($ceRecursos) > 0): ?>
    <section class="ce-seccion" id="ce-recursos">
        <div class="ce-wrap">
            <?php if ($ceRecursosTitulo !== ''): ?><h2 class="titulo-seccion"><?php echo h($ceRecursosTitulo); ?></h2><?php endif; ?>
            <?php if ($ceRecursosSubtitulo !== ''): ?><p class="subtitulo-seccion"><?php echo h($ceRecursosSubtitulo); ?></p><?php endif; ?>

            <div class="ce-recursos-grid">
                <?php foreach ($ceRecursos as $recurso): ?>
                <article class="ce-recurso">
                    <div class="ce-recurso-icono" aria-hidden="true">
                        <?php if ($recurso['numero'] === 1): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                        <?php elseif ($recurso['numero'] === 2): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        <?php elseif ($recurso['numero'] === 3): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="M9 12l2 2 4-4"></path>
                            </svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                <line x1="8" y1="7" x2="16" y2="7"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($recurso['tipo'] !== ''): ?><span class="ce-recurso-tipo"><?php echo h($recurso['tipo']); ?></span><?php endif; ?>
                        <?php if ($recurso['titulo'] !== ''): ?><h3><?php echo h($recurso['titulo']); ?></h3><?php endif; ?>
                        <?php if ($recurso['texto'] !== ''): ?><p><?php echo h($recurso['texto']); ?></p><?php endif; ?>
                        <?php if ($recurso['enlace'] !== '' && $recurso['enlace_texto'] !== ''): ?>
                            <a class="ce-recurso-enlace" href="<?php echo h($recurso['enlace']); ?>"><?php echo h($recurso['enlace_texto']); ?></a>
                        <?php elseif ($recurso['enlace_texto'] !== ''): ?>
                            <span class="ce-recurso-enlace"><?php echo h($recurso['enlace_texto']); ?></span>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Canal de Contacto y Reportes -->
    <section class="ce-seccion ce-seccion--blanca" id="ce-contacto">
        <div class="ce-wrap">
            <?php if ($ceContactoTitulo !== ''): ?><h2 class="titulo-seccion"><?php echo h($ceContactoTitulo); ?></h2><?php endif; ?>
            <?php if ($ceContactoSubtitulo !== ''): ?><p class="subtitulo-seccion"><?php echo h($ceContactoSubtitulo); ?></p><?php endif; ?>

            <div class="ce-contacto-grid">
                <div class="ce-form-card">
                    <p class="ce-form-ok" id="ce-form-ok" role="status" tabindex="-1" hidden><?php echo h($ceFormOk); ?></p>

                    <form action="includes/api_centro_estudiantes.php" method="post" data-ajax="true" id="formCentroEstudiantes"
                          data-ajax-success="form.reset(); var ok = document.getElementById('ce-form-ok'); if (ok) { ok.hidden = false; ok.focus(); }">
                        <div class="ce-form-campos-dobles">
                            <div class="campo">
                                <label for="ce-nombre"><?php echo h($ceFormNombreLabel); ?></label>
                                <input type="text" id="ce-nombre" name="nombre" maxlength="120" autocomplete="name" required>
                            </div>
                            <div class="campo">
                                <label for="ce-email"><?php echo h($ceFormEmailLabel); ?></label>
                                <input type="email" id="ce-email" name="email" maxlength="160" autocomplete="email" placeholder="tucorreo@ejemplo.com" required>
                            </div>
                        </div>

                        <div class="ce-form-campos-dobles">
                            <div class="campo">
                                <label for="ce-carrera"><?php echo h($ceFormCarreraLabel); ?></label>
                                <input type="text" id="ce-carrera" name="carrera" maxlength="120"<?php echo $ceFormCarreraPlaceholder !== '' ? ' placeholder="' . h($ceFormCarreraPlaceholder) . '"' : ''; ?> required>
                            </div>
                            <div class="campo">
                                <label for="ce-motivo"><?php echo h($ceFormMotivoLabel); ?></label>
                                <select id="ce-motivo" name="motivo" required>
                                    <option value="">Selecciona una opción</option>
                                    <?php foreach ($ceFormMotivoOpciones as $opcion): ?>
                                        <option value="<?php echo h($opcion); ?>"><?php echo h($opcion); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="campo">
                            <label for="ce-mensaje"><?php echo h($ceFormMensajeLabel); ?></label>
                            <textarea id="ce-mensaje" name="mensaje" rows="5" maxlength="2000"<?php echo $ceFormMensajePlaceholder !== '' ? ' placeholder="' . h($ceFormMensajePlaceholder) . '"' : ''; ?> required></textarea>
                        </div>

                        <div class="ce-form-acciones">
                            <button type="submit" class="btn-guardar"><?php echo h($ceFormBoton); ?></button>
                            <?php if ($ceFormPrivacidad !== ''): ?><p class="ce-form-privacidad"><?php echo h($ceFormPrivacidad); ?></p><?php endif; ?>
                        </div>
                    </form>
                </div>

                <?php if ($cePanelVisible): ?>
                <aside class="ce-contacto-panel" aria-label="Otras vías de contacto">
                    <?php if ($cePanelTitulo !== ''): ?><h3><?php echo h($cePanelTitulo); ?></h3><?php endif; ?>
                    <?php if ($cePanelTexto !== ''): ?><p><?php echo h($cePanelTexto); ?></p><?php endif; ?>

                    <ul class="ce-contacto-lista">
                        <?php if ($ceCorreo !== ''): ?>
                        <li>
                            <?php if ($ceCorreoHref !== ''): ?>
                            <a href="<?php echo h($ceCorreoHref); ?>">
                            <?php else: ?>
                            <div class="ce-dato">
                            <?php endif; ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                <span>
                                    <strong><?php echo h($ceCorreoLabel); ?></strong>
                                    <?php echo h($ceCorreo); ?>
                                </span>
                            <?php if ($ceCorreoHref !== ''): ?>
                            </a>
                            <?php else: ?>
                            </div>
                            <?php endif; ?>
                        </li>
                        <?php endif; ?>

                        <?php if ($ceHorario !== ''): ?>
                        <li>
                            <div class="ce-dato">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <span>
                                    <strong><?php echo h($ceHorarioLabel); ?></strong>
                                    <?php echo h($ceHorario); ?>
                                </span>
                            </div>
                        </li>
                        <?php endif; ?>

                        <?php if ($ceUbicacion !== ''): ?>
                        <li>
                            <div class="ce-dato">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <span>
                                    <strong><?php echo h($ceUbicacionLabel); ?></strong>
                                    <?php echo h($ceUbicacion); ?>
                                </span>
                            </div>
                        </li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($ceInstagram !== '' || $ceX !== '' || $ceCorreoHref !== ''): ?>
                    <div class="ce-redes">
                        <?php if ($ceInstagram !== ''): ?>
                        <a href="<?php echo h($ceInstagram); ?>" title="Instagram del Centro de Estudiantes" aria-label="Instagram" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                            </svg>
                        </a>
                        <?php endif; ?>
                        <?php if ($ceX !== ''): ?>
                        <a href="<?php echo h($ceX); ?>" title="X (Twitter) del Centro de Estudiantes" aria-label="X (Twitter)" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4l16 16"></path>
                                <path d="M20 4L4 20"></path>
                            </svg>
                        </a>
                        <?php endif; ?>
                        <?php if ($ceCorreoHref !== ''): ?>
                        <a href="<?php echo h($ceCorreoHref); ?>" title="Escribir al Centro de Estudiantes" aria-label="Correo electrónico">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </aside>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>

<?php include 'includes/footer.php'; ?>
