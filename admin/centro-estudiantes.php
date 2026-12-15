<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
requiereAdmin();

global $repository, $CONTENIDO;

$msg = '';
$msgError = false;

// Cargar valores guardados
$guardado = $repository->read('config_textos');
if (!empty($guardado) && is_array($guardado)) {
    $CONTENIDO = array_merge($CONTENIDO, $guardado);
}

function ce_admin_valor($clave) {
    global $CONTENIDO;
    return isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
}

/**
 * Guarda una fotografía de la junta directiva en data/centro-estudiantes/.
 * Devuelve array($ok, $resultado, $huboArchivo).
 */
function ce_admin_subir_foto($campo) {
    if (!isset($_FILES[$campo]) || !is_array($_FILES[$campo])) {
        return array(false, '', false);
    }
    if ($_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return array(false, '', false);
    }
    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        return array(false, 'Error al subir la fotografía (código ' . (int)$_FILES[$campo]['error'] . '). Verifique el tamaño permitido por el servidor.', true);
    }

    $nombreOriginal = $_FILES[$campo]['name'];
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
    $permitidas = array('jpg', 'jpeg', 'png', 'webp', 'gif');
    if (!in_array($extension, $permitidas, true)) {
        return array(false, 'Formato no permitido en "' . $nombreOriginal . '". Use JPG, PNG, WEBP o GIF.', true);
    }
    if ((int)$_FILES[$campo]['size'] > 5 * 1024 * 1024) {
        return array(false, 'La fotografía "' . $nombreOriginal . '" supera el tamaño máximo de 5 MB.', true);
    }
    if (@getimagesize($_FILES[$campo]['tmp_name']) === false) {
        return array(false, 'El archivo "' . $nombreOriginal . '" no es una imagen válida.', true);
    }

    $directorio = dirname(__FILE__) . '/../data/centro-estudiantes/';
    if (!is_dir($directorio)) {
        @mkdir($directorio, 0755, true);
    }
    $nuevoNombre = 'ce_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $extension;
    if (!@move_uploaded_file($_FILES[$campo]['tmp_name'], $directorio . $nuevoNombre)) {
        return array(false, 'No se pudo guardar la fotografía. Verifique los permisos de escritura en /data/centro-estudiantes/.', true);
    }
    return array(true, $nuevoNombre, true);
}

/**
 * Elimina del disco una fotografía local del Centro de Estudiantes.
 * No intenta borrar imágenes externas (http/https).
 */
function ce_admin_eliminar_foto($valor) {
    $valor = trim((string)$valor);
    if ($valor === '' || preg_match('#^https?://#i', $valor)) {
        return;
    }
    $archivo = basename($valor);
    $ruta = dirname(__FILE__) . '/../data/centro-estudiantes/' . $archivo;
    if ($archivo !== '' && is_file($ruta)) {
        @unlink($ruta);
    }
}

if (isset($_POST['guardar_centro'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
        $msgError = true;
    } else {
        $errores = array();

        // Guardar las fotografías anteriores para limpiar archivos reemplazados
        $fotosAnteriores = array();
        for ($i = 1; $i <= 6; $i++) {
            $fotosAnteriores[$i] = trim((string)ce_admin_valor('CE_MIEMBRO_' . $i . '_FOTO'));
        }

        // 1. Guardar todos los campos de texto editables (prefijo ph_)
        foreach ($_POST as $clave => $valor) {
            if (substr($clave, 0, 3) === 'ph_') {
                $CONTENIDO[substr($clave, 3)] = is_array($valor) ? '' : trim($valor);
            }
        }

        // 2. Quitar fotografías marcadas por el administrador
        for ($i = 1; $i <= 6; $i++) {
            if (!empty($_POST['quitar_foto_' . $i])) {
                $CONTENIDO['CE_MIEMBRO_' . $i . '_FOTO'] = '';
            }
        }

        // 3. Reemplazar fotografías con los archivos subidos
        for ($i = 1; $i <= 6; $i++) {
            list($ok, $resultado, $huboArchivo) = ce_admin_subir_foto('foto_miembro_' . $i);
            if ($huboArchivo) {
                if ($ok) {
                    $CONTENIDO['CE_MIEMBRO_' . $i . '_FOTO'] = $resultado;
                } else {
                    $errores[] = $resultado;
                }
            }
        }

        // 4. Eliminar del disco las fotografías locales que fueron reemplazadas o quitadas
        for ($i = 1; $i <= 6; $i++) {
            $fotoActual = trim((string)ce_admin_valor('CE_MIEMBRO_' . $i . '_FOTO'));
            if ($fotosAnteriores[$i] !== '' && $fotosAnteriores[$i] !== $fotoActual) {
                ce_admin_eliminar_foto($fotosAnteriores[$i]);
            }
        }

        if ($repository->write('config_textos', $CONTENIDO)) {
            if (count($errores) > 0) {
                $msg = 'Los textos se guardaron, pero hubo problemas con algunas fotografías: ' . implode(' ', $errores);
                $msgError = true;
            } else {
                $msg = 'Contenido del Centro de Estudiantes guardado correctamente.';
            }
        } else {
            $msg = 'No se pudo guardar el contenido.';
            $msgError = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Centro de Estudiantes - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="biblioteca.php">Biblioteca</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php" class="activo">Centro de Estudiantes</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliografía</a></li>
                <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Centro de Estudiantes</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <a class="btn-volver" href="../centro-de-estudiantes.php" target="_blank" style="margin-left:8px;">Ver página →</a>

            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <p class="nota">Edite todos los textos, datos de contacto, enlaces y fotografías de la página <strong>Centro de Estudiantes</strong>. Deje un campo vacío para ocultar ese contenido en la página pública; los campos esenciales del formulario usan un texto de respaldo.</p>

            <form method="post" action="centro-estudiantes.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

                <div class="grupo">
                    <h3>Encabezado de la página</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta superior</label>
                            <input type="text" name="ph_CE_EYEBROW" value="<?php echo h(ce_admin_valor('CE_EYEBROW')); ?>" placeholder="Representación estudiantil">
                        </div>
                        <div class="campo">
                            <label>Título de la página</label>
                            <input type="text" name="ph_CE_TITULO" value="<?php echo h(ce_admin_valor('CE_TITULO')); ?>" placeholder="Centro de Estudiantes">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Texto introductorio</label>
                        <textarea name="ph_CE_INTRO" rows="4"><?php echo h(ce_admin_valor('CE_INTRO')); ?></textarea>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Botones y navegación</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Botón principal - Texto</label>
                            <input type="text" name="ph_CE_CTA_1_TEXTO" value="<?php echo h(ce_admin_valor('CE_CTA_1_TEXTO')); ?>" placeholder="Contáctanos">
                        </div>
                        <div class="campo">
                            <label>Botón principal - Enlace</label>
                            <input type="text" name="ph_CE_CTA_1_ENLACE" value="<?php echo h(ce_admin_valor('CE_CTA_1_ENLACE')); ?>" placeholder="#ce-contacto">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Botón secundario - Texto</label>
                            <input type="text" name="ph_CE_CTA_2_TEXTO" value="<?php echo h(ce_admin_valor('CE_CTA_2_TEXTO')); ?>" placeholder="Conoce nuestros servicios">
                        </div>
                        <div class="campo">
                            <label>Botón secundario - Enlace</label>
                            <input type="text" name="ph_CE_CTA_2_ENLACE" value="<?php echo h(ce_admin_valor('CE_CTA_2_ENLACE')); ?>" placeholder="#ce-servicios">
                        </div>
                    </div>

                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Enlace de navegación <?php echo $i; ?> - Texto</label>
                            <input type="text" name="ph_CE_NAV_<?php echo $i; ?>_TEXTO" value="<?php echo h(ce_admin_valor('CE_NAV_' . $i . '_TEXTO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Enlace de navegación <?php echo $i; ?> - Destino</label>
                            <input type="text" name="ph_CE_NAV_<?php echo $i; ?>_ENLACE" value="<?php echo h(ce_admin_valor('CE_NAV_' . $i . '_ENLACE')); ?>" placeholder="#ce-servicios">
                        </div>
                    </div>
                    <?php endfor; ?>
                    <p class="nota">Puede usar anclas de la misma página (por ejemplo <code>#ce-contacto</code>), rutas internas (<code>biblioteca.php</code>) o enlaces completos (<code>https://...</code>).</p>
                </div>

                <div class="grupo">
                    <h3>Funciones y Servicios</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_CE_SERVICIOS_TITULO" value="<?php echo h(ce_admin_valor('CE_SERVICIOS_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo de la sección</label>
                            <textarea name="ph_CE_SERVICIOS_SUBTITULO" rows="3"><?php echo h(ce_admin_valor('CE_SERVICIOS_SUBTITULO')); ?></textarea>
                        </div>
                    </div>

                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="grupo" style="background:#f8fafb; margin-bottom:18px;">
                        <h3 style="font-size:1rem;">Servicio <?php echo $i; ?></h3>
                        <div class="campo">
                            <label>Título</label>
                            <input type="text" name="ph_CE_SERVICIO_<?php echo $i; ?>_TITULO" value="<?php echo h(ce_admin_valor('CE_SERVICIO_' . $i . '_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Descripción</label>
                            <textarea name="ph_CE_SERVICIO_<?php echo $i; ?>_TEXTO" rows="3"><?php echo h(ce_admin_valor('CE_SERVICIO_' . $i . '_TEXTO')); ?></textarea>
                        </div>
                        <div class="campo">
                            <label>Lista de beneficios</label>
                            <textarea name="ph_CE_SERVICIO_<?php echo $i; ?>_ITEMS" rows="4"><?php echo h(ce_admin_valor('CE_SERVICIO_' . $i . '_ITEMS')); ?></textarea>
                            <p class="nota">Un elemento por línea. Si deja este campo vacío, la tarjeta no mostrará lista.</p>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="grupo">
                    <h3>Junta Directiva</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_CE_JUNTA_TITULO" value="<?php echo h(ce_admin_valor('CE_JUNTA_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo de la sección</label>
                            <textarea name="ph_CE_JUNTA_SUBTITULO" rows="3"><?php echo h(ce_admin_valor('CE_JUNTA_SUBTITULO')); ?></textarea>
                        </div>
                    </div>

                    <?php for ($i = 1; $i <= 6; $i++): ?>
                    <?php
                    $claveFoto = 'CE_MIEMBRO_' . $i . '_FOTO';
                    $fotoValor = trim((string)ce_admin_valor($claveFoto));
                    $fotoSrc = '';
                    if ($fotoValor !== '') {
                        if (preg_match('#^https?://#i', $fotoValor)) {
                            $fotoSrc = $fotoValor;
                        } else {
                            $archivoFoto = basename($fotoValor);
                            if (is_file(dirname(__FILE__) . '/../data/centro-estudiantes/' . $archivoFoto)) {
                                $fotoSrc = '../data/centro-estudiantes/' . rawurlencode($archivoFoto);
                            }
                        }
                    }
                    ?>
                    <div class="grupo" style="background:#f8fafb; margin-bottom:18px;">
                        <h3 style="font-size:1rem;">Miembro <?php echo $i; ?></h3>
                        <div class="campos-dobles">
                            <div class="campo">
                                <label>Cargo</label>
                                <input type="text" name="ph_CE_MIEMBRO_<?php echo $i; ?>_CARGO" value="<?php echo h(ce_admin_valor('CE_MIEMBRO_' . $i . '_CARGO')); ?>">
                            </div>
                            <div class="campo">
                                <label>Nombre y apellido</label>
                                <input type="text" name="ph_CE_MIEMBRO_<?php echo $i; ?>_NOMBRE" value="<?php echo h(ce_admin_valor('CE_MIEMBRO_' . $i . '_NOMBRE')); ?>">
                            </div>
                        </div>
                        <div class="campos-dobles">
                            <div class="campo">
                                <label>Período</label>
                                <input type="text" name="ph_CE_MIEMBRO_<?php echo $i; ?>_PERIODO" value="<?php echo h(ce_admin_valor('CE_MIEMBRO_' . $i . '_PERIODO')); ?>">
                            </div>
                            <div class="campo">
                                <label>Iniciales del avatar (si no hay foto)</label>
                                <input type="text" name="ph_CE_MIEMBRO_<?php echo $i; ?>_INICIALES" value="<?php echo h(ce_admin_valor('CE_MIEMBRO_' . $i . '_INICIALES')); ?>" maxlength="3" placeholder="PR">
                            </div>
                        </div>
                        <div class="campo">
                            <label>Fotografía (URL externa o archivo actual)</label>
                            <input type="text" name="ph_<?php echo $claveFoto; ?>" value="<?php echo h(ce_admin_valor($claveFoto)); ?>" placeholder="https://... o ce_20260101_abcd1234.jpg">
                        </div>
                        <div class="campo">
                            <label>Subir nueva fotografía</label>
                            <input type="file" name="foto_miembro_<?php echo $i; ?>" accept="image/jpeg,image/png,image/webp,image/gif">
                            <p class="nota">JPG, PNG, WEBP o GIF. Máximo 5 MB. Si sube una imagen, reemplaza la fotografía actual.</p>
                            <?php if ($fotoSrc !== ''): ?>
                                <p style="margin:8px 0;"><img src="<?php echo h($fotoSrc); ?>" alt="Fotografía del miembro <?php echo $i; ?>" style="max-width:120px;border-radius:12px;border:1px solid #ddd;"></p>
                            <?php endif; ?>
                            <?php if ($fotoValor !== ''): ?>
                                <label class="campo-check" style="margin:8px 0 0;font-weight:400;">
                                    <input type="checkbox" name="quitar_foto_<?php echo $i; ?>" value="1" style="width:auto;margin-top:3px;">
                                    <span>Eliminar la fotografía actual al guardar</span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endfor; ?>

                    <div class="campo">
                        <label>Nota al pie de la sección</label>
                        <textarea name="ph_CE_JUNTA_NOTA" rows="3"><?php echo h(ce_admin_valor('CE_JUNTA_NOTA')); ?></textarea>
                        <p class="nota">Déjela vacía para ocultar la nota.</p>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Recursos y Anuncios</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_CE_RECURSOS_TITULO" value="<?php echo h(ce_admin_valor('CE_RECURSOS_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo de la sección</label>
                            <textarea name="ph_CE_RECURSOS_SUBTITULO" rows="3"><?php echo h(ce_admin_valor('CE_RECURSOS_SUBTITULO')); ?></textarea>
                        </div>
                    </div>

                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="grupo" style="background:#f8fafb; margin-bottom:18px;">
                        <h3 style="font-size:1rem;">Recurso <?php echo $i; ?></h3>
                        <div class="campos-dobles">
                            <div class="campo">
                                <label>Tipo / Categoría</label>
                                <input type="text" name="ph_CE_RECURSO_<?php echo $i; ?>_TIPO" value="<?php echo h(ce_admin_valor('CE_RECURSO_' . $i . '_TIPO')); ?>" placeholder="Anuncio">
                            </div>
                            <div class="campo">
                                <label>Título</label>
                                <input type="text" name="ph_CE_RECURSO_<?php echo $i; ?>_TITULO" value="<?php echo h(ce_admin_valor('CE_RECURSO_' . $i . '_TITULO')); ?>">
                            </div>
                        </div>
                        <div class="campo">
                            <label>Descripción</label>
                            <textarea name="ph_CE_RECURSO_<?php echo $i; ?>_TEXTO" rows="3"><?php echo h(ce_admin_valor('CE_RECURSO_' . $i . '_TEXTO')); ?></textarea>
                        </div>
                        <div class="campos-dobles">
                            <div class="campo">
                                <label>Texto del enlace</label>
                                <input type="text" name="ph_CE_RECURSO_<?php echo $i; ?>_ENLACE_TEXTO" value="<?php echo h(ce_admin_valor('CE_RECURSO_' . $i . '_ENLACE_TEXTO')); ?>" placeholder="Ver más">
                            </div>
                            <div class="campo">
                                <label>Destino del enlace</label>
                                <input type="text" name="ph_CE_RECURSO_<?php echo $i; ?>_ENLACE" value="<?php echo h(ce_admin_valor('CE_RECURSO_' . $i . '_ENLACE')); ?>" placeholder="https://... o pagina.php">
                            </div>
                        </div>
                        <p class="nota">Si deja vacío el texto del enlace, la tarjeta no mostrará el botón. Puede usar <code>mailto:correo@dominio.com</code> para abrir el correo.</p>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="grupo">
                    <h3>Sección de Contacto</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título de la sección</label>
                            <input type="text" name="ph_CE_CONTACTO_TITULO" value="<?php echo h(ce_admin_valor('CE_CONTACTO_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Subtítulo de la sección</label>
                            <textarea name="ph_CE_CONTACTO_SUBTITULO" rows="3"><?php echo h(ce_admin_valor('CE_CONTACTO_SUBTITULO')); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Formulario de contacto</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta del nombre</label>
                            <input type="text" name="ph_CE_FORM_NOMBRE_LABEL" value="<?php echo h(ce_admin_valor('CE_FORM_NOMBRE_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Etiqueta del correo electrónico</label>
                            <input type="text" name="ph_CE_FORM_EMAIL_LABEL" value="<?php echo h(ce_admin_valor('CE_FORM_EMAIL_LABEL')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta de carrera / semestre</label>
                            <input type="text" name="ph_CE_FORM_CARRERA_LABEL" value="<?php echo h(ce_admin_valor('CE_FORM_CARRERA_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto de ayuda de carrera / semestre</label>
                            <input type="text" name="ph_CE_FORM_CARRERA_PLACEHOLDER" value="<?php echo h(ce_admin_valor('CE_FORM_CARRERA_PLACEHOLDER')); ?>" placeholder="Ingeniería Civil · 5.º semestre">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta del motivo</label>
                            <input type="text" name="ph_CE_FORM_MOTIVO_LABEL" value="<?php echo h(ce_admin_valor('CE_FORM_MOTIVO_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Opciones del motivo</label>
                            <textarea name="ph_CE_FORM_MOTIVO_OPCIONES" rows="5"><?php echo h(ce_admin_valor('CE_FORM_MOTIVO_OPCIONES')); ?></textarea>
                            <p class="nota">Una opción por línea.</p>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta del mensaje</label>
                            <input type="text" name="ph_CE_FORM_MENSAJE_LABEL" value="<?php echo h(ce_admin_valor('CE_FORM_MENSAJE_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto de ayuda del mensaje</label>
                            <input type="text" name="ph_CE_FORM_MENSAJE_PLACEHOLDER" value="<?php echo h(ce_admin_valor('CE_FORM_MENSAJE_PLACEHOLDER')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Texto del botón de envío</label>
                            <input type="text" name="ph_CE_FORM_BOTON" value="<?php echo h(ce_admin_valor('CE_FORM_BOTON')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto de privacidad</label>
                            <input type="text" name="ph_CE_FORM_PRIVACIDAD" value="<?php echo h(ce_admin_valor('CE_FORM_PRIVACIDAD')); ?>">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Mensaje de confirmación al enviar</label>
                        <textarea name="ph_CE_FORM_OK" rows="2"><?php echo h(ce_admin_valor('CE_FORM_OK')); ?></textarea>
                    </div>
                </div>

                <div class="grupo">
                    <h3>Datos de contacto y redes sociales</h3>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Título del panel lateral</label>
                            <input type="text" name="ph_CE_PANEL_TITULO" value="<?php echo h(ce_admin_valor('CE_PANEL_TITULO')); ?>">
                        </div>
                        <div class="campo">
                            <label>Texto del panel lateral</label>
                            <textarea name="ph_CE_PANEL_TEXTO" rows="3"><?php echo h(ce_admin_valor('CE_PANEL_TEXTO')); ?></textarea>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Correo institucional</label>
                            <input type="email" name="ph_CE_CORREO" value="<?php echo h(ce_admin_valor('CE_CORREO')); ?>" placeholder="centro.estudiantes@ucv.ve">
                        </div>
                        <div class="campo">
                            <label>Etiqueta del correo</label>
                            <input type="text" name="ph_CE_CORREO_LABEL" value="<?php echo h(ce_admin_valor('CE_CORREO_LABEL')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta del horario</label>
                            <input type="text" name="ph_CE_HORARIO_LABEL" value="<?php echo h(ce_admin_valor('CE_HORARIO_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Horario de atención</label>
                            <input type="text" name="ph_CE_HORARIO" value="<?php echo h(ce_admin_valor('CE_HORARIO')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Etiqueta de la ubicación</label>
                            <input type="text" name="ph_CE_UBICACION_LABEL" value="<?php echo h(ce_admin_valor('CE_UBICACION_LABEL')); ?>">
                        </div>
                        <div class="campo">
                            <label>Ubicación</label>
                            <input type="text" name="ph_CE_UBICACION" value="<?php echo h(ce_admin_valor('CE_UBICACION')); ?>">
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Instagram (URL)</label>
                            <input type="text" name="ph_CE_INSTAGRAM" value="<?php echo h(ce_admin_valor('CE_INSTAGRAM')); ?>" placeholder="https://www.instagram.com/...">
                        </div>
                        <div class="campo">
                            <label>X / Twitter (URL)</label>
                            <input type="text" name="ph_CE_X" value="<?php echo h(ce_admin_valor('CE_X')); ?>" placeholder="https://x.com/...">
                        </div>
                    </div>
                    <p class="nota">Deje vacía una red social para ocultar su botón. El correo se usa también en el formulario y en el botón de correo del panel.</p>
                </div>

                <button type="submit" name="guardar_centro" class="btn-guardar">Guardar Centro de Estudiantes</button>
            </form>
        </main>
    </div>
</body>
</html>
