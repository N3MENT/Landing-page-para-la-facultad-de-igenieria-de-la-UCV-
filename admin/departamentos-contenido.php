<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
require_once dirname(__FILE__) . '/../includes/departamentos_data.php';
requiereAdmin();

global $repository;

$msg = '';
$msgError = false;

function dep_indice_por_slug($lista, $slug) {
    foreach ($lista as $i => $d) {
        if (isset($d['slug']) && $d['slug'] === $slug) { return $i; }
    }
    return null;
}

function dep_decir($texto, $error = false) {
    global $msg, $msgError;
    $msg = $texto;
    $msgError = $error;
}

function dep_guardar_lista($lista, $okMsg) {
    global $repository;
    if (departamentos_guardar($repository, $lista)) {
        dep_decir($okMsg, false);
        return true;
    }
    dep_decir('No se pudo guardar el contenido. Inténtelo nuevamente.', true);
    return false;
}

function dep_subir_archivo($file, $subdir, $extensiones, $maxBytes) {
    return subir_archivo_admin($file, $subdir, $extensiones, $maxBytes);
}

function dep_valor_post($clave) {
    return isset($_POST[$clave]) ? trim((string)$_POST[$clave]) : '';
}

$lista = departamentos_cargar($repository);
$slug = isset($_GET['dep']) ? slug_texto($_GET['dep']) : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dep'])) {
    $slug = slug_texto($_POST['dep']);
}
if ($slug === '' || dep_indice_por_slug($lista, $slug) === null) {
    $slug = isset($lista[0]['slug']) ? $lista[0]['slug'] : 'automatica';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        dep_decir('Token de seguridad inválido.', true);
    } else {
        $idxDep = dep_indice_por_slug($lista, $slug);
        $dep = $lista[$idxDep];
        $accion = '';
        foreach (array('guardar_general', 'eliminar_banner', 'guardar_asignatura', 'eliminar_asignatura', 'guardar_laboratorio', 'eliminar_laboratorio', 'guardar_docente', 'eliminar_docente') as $boton) {
            if (isset($_POST[$boton])) { $accion = $boton; break; }
        }

        if ($accion === 'guardar_general') {
            $dep['nombre_oficial'] = dep_valor_post('nombre_oficial');
            $dep['enfoque'] = dep_valor_post('enfoque');
            $dep['descripcion'] = dep_valor_post('descripcion');
            $dep['jefe'] = dep_valor_post('jefe');
            $dep['correo'] = dep_valor_post('correo');
            $dep['ubicacion_horario'] = dep_valor_post('ubicacion_horario');
            if ($dep['nombre_oficial'] === '') { $dep['nombre_oficial'] = 'Departamento de ' . $dep['nombre']; }

            if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
                $subida = dep_subir_archivo($_FILES['banner'], 'departamentos', array('jpg', 'jpeg', 'png', 'webp'), 8 * 1024 * 1024);
                if ($subida['ok']) {
                    $anterior = isset($dep['banner']) ? $dep['banner'] : '';
                    if ($anterior !== '' && $anterior !== $subida['url']) { borrar_archivo_admin($anterior, 'departamentos'); }
                    $dep['banner'] = $subida['url'];
                } else {
                    dep_decir($subida['error'], true);
                }
            }
            if ($msg === '') {
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, 'Información general y jefatura actualizadas.');
            }
        } elseif ($accion === 'eliminar_banner') {
            if (!empty($dep['banner'])) { borrar_archivo_admin($dep['banner'], 'departamentos'); }
            $dep['banner'] = '';
            $lista[$idxDep] = $dep;
            dep_guardar_lista($lista, 'Banner eliminado.');
        } elseif ($accion === 'guardar_asignatura') {
            $codigo = dep_valor_post('codigo');
            $nombre = dep_valor_post('nombre');
            $semestre = dep_valor_post('semestre');
            $uc = dep_valor_post('uc');
            $tipo = dep_valor_post('tipo');
            $archivoActual = dep_valor_post('archivo_actual');
            $idx = dep_valor_post('idx');
            $editar = ($idx !== '' && is_numeric($idx) && isset($dep['asignaturas'][(int)$idx]));
            $urlPdf = $editar && isset($dep['asignaturas'][(int)$idx]['programa_pdf']) ? $dep['asignaturas'][(int)$idx]['programa_pdf'] : $archivoActual;
            $error = '';

            if (isset($_FILES['programa_pdf']) && $_FILES['programa_pdf']['error'] === UPLOAD_ERR_OK) {
                $subida = dep_subir_archivo($_FILES['programa_pdf'], 'documentos', array('pdf'), 25 * 1024 * 1024);
                if ($subida['ok']) {
                    if ($urlPdf !== '' && $urlPdf !== $subida['url']) { borrar_archivo_admin($urlPdf, 'documentos'); }
                    $urlPdf = $subida['url'];
                } else {
                    $error = $subida['error'];
                }
            }
            if (!in_array($tipo, departamento_tipos_asignatura(), true)) { $tipo = 'Obligatoria'; }
            if ($codigo === '' && $nombre === '') {
                $error = 'Indique el código o el nombre de la asignatura.';
            }
            if ($error !== '') {
                dep_decir($error, true);
            } else {
                $fila = array(
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'semestre' => $semestre,
                    'uc' => $uc,
                    'tipo' => $tipo,
                    'programa_pdf' => $urlPdf,
                );
                if ($editar) {
                    $dep['asignaturas'][(int)$idx] = $fila;
                    $ok = 'Asignatura actualizada.';
                } else {
                    $dep['asignaturas'][] = $fila;
                    $ok = 'Asignatura agregada.';
                }
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, $ok);
            }
        } elseif ($accion === 'eliminar_asignatura') {
            $idx = dep_valor_post('idx');
            if ($idx !== '' && is_numeric($idx) && isset($dep['asignaturas'][(int)$idx])) {
                $i = (int)$idx;
                if (!empty($dep['asignaturas'][$i]['programa_pdf'])) {
                    borrar_archivo_admin($dep['asignaturas'][$i]['programa_pdf'], 'documentos');
                }
                array_splice($dep['asignaturas'], $i, 1);
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, 'Asignatura eliminada.');
            }
        } elseif ($accion === 'guardar_laboratorio') {
            $nombre = dep_valor_post('nombre');
            $idx = dep_valor_post('idx');
            $editar = ($idx !== '' && is_numeric($idx) && isset($dep['laboratorios'][(int)$idx]));
            if ($nombre === '') {
                dep_decir('Indique el nombre del laboratorio o taller.', true);
            } else {
                $fila = array(
                    'nombre' => $nombre,
                    'ubicacion' => dep_valor_post('ubicacion'),
                    'actividades' => dep_valor_post('actividades'),
                    'encargado' => dep_valor_post('encargado'),
                );
                if ($editar) {
                    $dep['laboratorios'][(int)$idx] = $fila;
                    $ok = 'Laboratorio actualizado.';
                } else {
                    $dep['laboratorios'][] = $fila;
                    $ok = 'Laboratorio agregado.';
                }
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, $ok);
            }
        } elseif ($accion === 'eliminar_laboratorio') {
            $idx = dep_valor_post('idx');
            if ($idx !== '' && is_numeric($idx) && isset($dep['laboratorios'][(int)$idx])) {
                array_splice($dep['laboratorios'], (int)$idx, 1);
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, 'Laboratorio eliminado.');
            }
        } elseif ($accion === 'guardar_docente') {
            $nombre = dep_valor_post('nombre');
            $escalafon = dep_valor_post('escalafon');
            $idx = dep_valor_post('idx');
            $editar = ($idx !== '' && is_numeric($idx) && isset($dep['planta'][(int)$idx]));
            if ($nombre === '') {
                dep_decir('Indique el nombre del docente.', true);
            } else {
                if (!in_array($escalafon, departamento_escalafones(), true)) { $escalafon = 'Asistente'; }
                $fila = array(
                    'nombre' => $nombre,
                    'escalafon' => $escalafon,
                    'catedra' => dep_valor_post('catedra'),
                    'correo' => dep_valor_post('correo'),
                );
                if ($editar) {
                    $dep['planta'][(int)$idx] = $fila;
                    $ok = 'Docente actualizado.';
                } else {
                    $dep['planta'][] = $fila;
                    $ok = 'Docente agregado a la planta profesoral.';
                }
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, $ok);
            }
        } elseif ($accion === 'eliminar_docente') {
            $idx = dep_valor_post('idx');
            if ($idx !== '' && is_numeric($idx) && isset($dep['planta'][(int)$idx])) {
                array_splice($dep['planta'], (int)$idx, 1);
                $lista[$idxDep] = $dep;
                dep_guardar_lista($lista, 'Docente eliminado.');
            }
        }
    }
}

// Recargar estado tras las escrituras
$lista = departamentos_cargar($repository);
$idxDep = dep_indice_por_slug($lista, $slug);
if ($idxDep === null) { $idxDep = 0; }
$dep = $lista[$idxDep];
$slug = $dep['slug'];
$bannerActual = departamento_url_archivo($dep['banner'], 'departamentos');

// Formularios de edición (por GET)
$formAsig = array('idx' => '', 'codigo' => '', 'nombre' => '', 'semestre' => '', 'uc' => '', 'tipo' => 'Obligatoria', 'programa_pdf' => '');
$formLab = array('idx' => '', 'nombre' => '', 'ubicacion' => '', 'actividades' => '', 'encargado' => '');
$formProf = array('idx' => '', 'nombre' => '', 'escalafon' => 'Titular', 'catedra' => '', 'correo' => '');
if (isset($_GET['editar_asignatura']) && is_numeric($_GET['editar_asignatura']) && isset($dep['asignaturas'][(int)$_GET['editar_asignatura']])) {
    $formAsig = array_merge($formAsig, $dep['asignaturas'][(int)$_GET['editar_asignatura']], array('idx' => (int)$_GET['editar_asignatura']));
}
if (isset($_GET['editar_laboratorio']) && is_numeric($_GET['editar_laboratorio']) && isset($dep['laboratorios'][(int)$_GET['editar_laboratorio']])) {
    $formLab = array_merge($formLab, $dep['laboratorios'][(int)$_GET['editar_laboratorio']], array('idx' => (int)$_GET['editar_laboratorio']));
}
if (isset($_GET['editar_docente']) && is_numeric($_GET['editar_docente']) && isset($dep['planta'][(int)$_GET['editar_docente']])) {
    $formProf = array_merge($formProf, $dep['planta'][(int)$_GET['editar_docente']], array('idx' => (int)$_GET['editar_docente']));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contenido de Departamentos - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Calendario / Eventos</a></li>
                <li><a href="servicios-academicos.php">Servicios académicos (PDFs)</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="pensum.php">Pensum</a></li>
                <li><a href="departamentos.php">Departamentos (landing)</a></li>
                <li><a href="departamentos-contenido.php" class="activo">Contenido de Departamentos</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Contenido de Departamentos</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <p class="nota">Administra la vista general (<code>/departamentos</code>) y las subpáginas (<code>/departamentos/[nombre]</code>). Los cambios se guardan en Supabase y los archivos en Storage.</p>

            <?php if ($msg): ?><div class="<?php echo $msgError ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <div class="dep-admin-tabs">
                <?php foreach ($lista as $d): ?>
                    <a href="departamentos-contenido.php?dep=<?php echo h($d['slug']); ?>" class="<?php echo $d['slug'] === $slug ? 'activo' : ''; ?>"><?php echo h($d['nombre']); ?></a>
                <?php endforeach; ?>
                <a href="../departamentos/<?php echo h($slug); ?>" target="_blank" rel="noopener noreferrer">Ver página pública ↗</a>
            </div>

            <div class="grupo">
                <h3>Información General y Jefatura — <?php echo h($dep['nombre_oficial']); ?></h3>
                <form method="post" action="departamentos-contenido.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                    <div class="campos-dobles">
                        <div class="campo"><label>Nombre Oficial</label><input type="text" name="nombre_oficial" value="<?php echo h($dep['nombre_oficial']); ?>" placeholder="Departamento de Automática"></div>
                        <div class="campo"><label>Enfoque (frase descriptiva, se muestra en cursiva)</label><input type="text" name="enfoque" value="<?php echo h($dep['enfoque']); ?>" placeholder="Control, instrumentación, robótica y mecatrónica."></div>
                    </div>
                    <div class="campo"><label>Descripción del Área (3 a 5 líneas)</label><textarea name="descripcion" rows="5" placeholder="Descripción académica, líneas de formación e investigación..."><?php echo h($dep['descripcion']); ?></textarea></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Jefe(a)</label><input type="text" name="jefe" value="<?php echo h($dep['jefe']); ?>" placeholder="Prof. Nombre y Apellido"></div>
                        <div class="campo"><label>Correo Institucional</label><input type="text" name="correo" value="<?php echo h($dep['correo']); ?>" placeholder="correo.departamento@ucv.ve"></div>
                    </div>
                    <div class="campo"><label>Ubicación y Horario</label><input type="text" name="ubicacion_horario" value="<?php echo h($dep['ubicacion_horario']); ?>" placeholder="Edificio, Piso, Oficina | Horario de atención"></div>
                    <div class="campo">
                        <label>Banner del laboratorio principal (1920 × 600 px)</label>
                        <input type="file" name="banner" accept="image/jpeg,image/png,image/webp">
                        <?php if ($bannerActual !== ''): ?>
                            <p style="margin:10px 0;"><img src="<?php echo h($bannerActual); ?>" alt="Banner actual" style="max-width:340px;border-radius:8px;border:1px solid #ddd;"></p>
                        <?php else: ?>
                            <p class="nota">Sin banner horizontal. Se mostrará el espacio de la plantilla.</p>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="guardar_general" class="btn-guardar">Guardar información general</button>
                </form>
                <?php if ($bannerActual !== ''): ?>
                    <form method="post" action="departamentos-contenido.php" style="margin-top:10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                        <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                        <button type="submit" name="eliminar_banner" class="btn-guardar" style="background:#c0392b;">Eliminar banner</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="grupo">
                <h3>Asignaturas Adscritas</h3>
                <p class="nota">Tabla filtrable en la página pública por nombre/código y tipo (Obligatoria / Electiva). Cada asignatura puede tener su Programa Sinóptico en PDF.</p>
                <form method="post" action="departamentos-contenido.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                    <input type="hidden" name="idx" value="<?php echo h($formAsig['idx']); ?>">
                    <input type="hidden" name="archivo_actual" value="<?php echo h($formAsig['programa_pdf']); ?>">
                    <div class="campos-dobles">
                        <div class="campo"><label>Código</label><input type="text" name="codigo" value="<?php echo h($formAsig['codigo']); ?>" placeholder="Ej.: MEC-301"></div>
                        <div class="campo"><label>Nombre de la Asignatura</label><input type="text" name="nombre" value="<?php echo h($formAsig['nombre']); ?>" placeholder="Ej.: Control Automático"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Semestre</label><input type="text" name="semestre" value="<?php echo h($formAsig['semestre']); ?>" placeholder="Ej.: 7"></div>
                        <div class="campo"><label>U.C.</label><input type="text" name="uc" value="<?php echo h($formAsig['uc']); ?>" placeholder="Ej.: 4"></div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo">
                            <label>Tipo</label>
                            <select name="tipo">
                                <?php foreach (departamento_tipos_asignatura() as $tipo): ?>
                                    <option value="<?php echo h($tipo); ?>" <?php echo $formAsig['tipo'] === $tipo ? 'selected' : ''; ?>><?php echo h($tipo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label>Programa Sinóptico (PDF)</label>
                            <input type="file" name="programa_pdf" accept=".pdf,application/pdf">
                            <?php
                                $pdfAsig = departamento_url_archivo($formAsig['programa_pdf'], 'documentos');
                                if ($pdfAsig !== '') { echo '<p><a href="' . h($pdfAsig) . '" target="_blank">PDF actual ↗</a></p>'; }
                            ?>
                        </div>
                    </div>
                    <button type="submit" name="guardar_asignatura" class="btn-guardar"><?php echo $formAsig['idx'] !== '' ? 'Actualizar asignatura' : 'Agregar asignatura'; ?></button>
                    <?php if ($formAsig['idx'] !== ''): ?><a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>" style="margin-left:12px;">Cancelar</a><?php endif; ?>
                </form>

                <table style="margin-top:18px;">
                    <thead><tr><th>Código</th><th>Asignatura</th><th>Sem.</th><th>U.C.</th><th>Tipo</th><th>PDF</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if (empty($dep['asignaturas'])): ?>
                        <tr><td colspan="7">No hay asignaturas registradas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dep['asignaturas'] as $i => $a): ?>
                            <?php $u = departamento_url_archivo(isset($a['programa_pdf']) ? $a['programa_pdf'] : '', 'documentos'); ?>
                            <tr>
                                <td><?php echo h(isset($a['codigo']) ? $a['codigo'] : ''); ?></td>
                                <td><?php echo h(isset($a['nombre']) ? $a['nombre'] : ''); ?></td>
                                <td><?php echo h(isset($a['semestre']) ? $a['semestre'] : ''); ?></td>
                                <td><?php echo h(isset($a['uc']) ? $a['uc'] : ''); ?></td>
                                <td><?php echo h(isset($a['tipo']) ? $a['tipo'] : ''); ?></td>
                                <td><?php echo $u !== '' ? '<a href="' . h($u) . '" target="_blank">Descargar</a>' : '—'; ?></td>
                                <td class="acciones">
                                    <a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>&editar_asignatura=<?php echo $i; ?>">Editar</a>
                                    <form method="post" action="departamentos-contenido.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                        <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                                        <input type="hidden" name="idx" value="<?php echo $i; ?>">
                                        <button type="submit" name="eliminar_asignatura" class="link-eliminar" onclick="return confirm('¿Eliminar esta asignatura?')">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="grupo">
                <h3>Laboratorios y Talleres Asociados</h3>
                <form method="post" action="departamentos-contenido.php">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                    <input type="hidden" name="idx" value="<?php echo h($formLab['idx']); ?>">
                    <div class="campo"><label>Nombre del Laboratorio</label><input type="text" name="nombre" value="<?php echo h($formLab['nombre']); ?>" placeholder="Ej.: Laboratorio de Control y Robótica"></div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Ubicación</label><input type="text" name="ubicacion" value="<?php echo h($formLab['ubicacion']); ?>" placeholder="Edificio, Piso, Sala"></div>
                        <div class="campo"><label>Encargado</label><input type="text" name="encargado" value="<?php echo h($formLab['encargado']); ?>" placeholder="Prof. Nombre y Apellido"></div>
                    </div>
                    <div class="campo"><label>Actividades y Equipamiento</label><textarea name="actividades" rows="3" placeholder="Equipos, prácticas y actividades desarrolladas..."><?php echo h($formLab['actividades']); ?></textarea></div>
                    <button type="submit" name="guardar_laboratorio" class="btn-guardar"><?php echo $formLab['idx'] !== '' ? 'Actualizar laboratorio' : 'Agregar laboratorio'; ?></button>
                    <?php if ($formLab['idx'] !== ''): ?><a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>" style="margin-left:12px;">Cancelar</a><?php endif; ?>
                </form>

                <table style="margin-top:18px;">
                    <thead><tr><th>Laboratorio</th><th>Ubicación</th><th>Actividades y Equipamiento</th><th>Encargado</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if (empty($dep['laboratorios'])): ?>
                        <tr><td colspan="5">No hay laboratorios registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dep['laboratorios'] as $i => $l): ?>
                            <tr>
                                <td><strong><?php echo h(isset($l['nombre']) ? $l['nombre'] : ''); ?></strong></td>
                                <td><?php echo h(isset($l['ubicacion']) ? $l['ubicacion'] : ''); ?></td>
                                <td><?php echo h(isset($l['actividades']) ? $l['actividades'] : ''); ?></td>
                                <td><?php echo h(isset($l['encargado']) ? $l['encargado'] : ''); ?></td>
                                <td class="acciones">
                                    <a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>&editar_laboratorio=<?php echo $i; ?>">Editar</a>
                                    <form method="post" action="departamentos-contenido.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                        <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                                        <input type="hidden" name="idx" value="<?php echo $i; ?>">
                                        <button type="submit" name="eliminar_laboratorio" class="link-eliminar" onclick="return confirm('¿Eliminar este laboratorio?')">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="grupo">
                <h3>Planta Profesoral</h3>
                <form method="post" action="departamentos-contenido.php">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                    <input type="hidden" name="idx" value="<?php echo h($formProf['idx']); ?>">
                    <div class="campos-dobles">
                        <div class="campo"><label>Nombre del Docente</label><input type="text" name="nombre" value="<?php echo h($formProf['nombre']); ?>" placeholder="Prof. Nombre y Apellido"></div>
                        <div class="campo">
                            <label>Escalafón</label>
                            <select name="escalafon">
                                <?php foreach (departamento_escalafones() as $escalafon): ?>
                                    <option value="<?php echo h($escalafon); ?>" <?php echo $formProf['escalafon'] === $escalafon ? 'selected' : ''; ?>><?php echo h($escalafon); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="campos-dobles">
                        <div class="campo"><label>Cátedra / Asignaturas</label><input type="text" name="catedra" value="<?php echo h($formProf['catedra']); ?>" placeholder="Ej.: Control Automático, Instrumentación"></div>
                        <div class="campo"><label>Correo Electrónico</label><input type="text" name="correo" value="<?php echo h($formProf['correo']); ?>" placeholder="nombre@ucv.ve"></div>
                    </div>
                    <button type="submit" name="guardar_docente" class="btn-guardar"><?php echo $formProf['idx'] !== '' ? 'Actualizar docente' : 'Agregar docente'; ?></button>
                    <?php if ($formProf['idx'] !== ''): ?><a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>" style="margin-left:12px;">Cancelar</a><?php endif; ?>
                </form>

                <table style="margin-top:18px;">
                    <thead><tr><th>Nombre del Docente</th><th>Escalafón</th><th>Cátedra / Asignaturas</th><th>Correo</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if (empty($dep['planta'])): ?>
                        <tr><td colspan="5">No hay docentes registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dep['planta'] as $i => $p): ?>
                            <tr>
                                <td><?php echo h(isset($p['nombre']) ? $p['nombre'] : ''); ?></td>
                                <td><?php echo h(isset($p['escalafon']) ? $p['escalafon'] : ''); ?></td>
                                <td><?php echo h(isset($p['catedra']) ? $p['catedra'] : ''); ?></td>
                                <td><?php echo h(isset($p['correo']) ? $p['correo'] : ''); ?></td>
                                <td class="acciones">
                                    <a href="departamentos-contenido.php?dep=<?php echo h($slug); ?>&editar_docente=<?php echo $i; ?>">Editar</a>
                                    <form method="post" action="departamentos-contenido.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                        <input type="hidden" name="dep" value="<?php echo h($slug); ?>">
                                        <input type="hidden" name="idx" value="<?php echo $i; ?>">
                                        <button type="submit" name="eliminar_docente" class="link-eliminar" onclick="return confirm('¿Eliminar este docente?')">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <style>
    .dep-admin-tabs { display:flex; flex-wrap:wrap; gap:10px; margin:18px 0 24px; }
    .dep-admin-tabs a { display:inline-block; padding:9px 15px; border-radius:999px; background:#fff; border:1px solid rgba(10,31,51,0.14); color:var(--azul-profundo); font-size:0.9rem; font-weight:700; text-decoration:none; }
    .dep-admin-tabs a.activo, .dep-admin-tabs a:hover { background:var(--azul-profundo); border-color:var(--azul-profundo); color:#fff; }
    .link-eliminar { background:none; border:none; padding:0; margin:0; color:#b00; font-size:0.9rem; cursor:pointer; text-decoration:underline; }
    </style>
</body>
</html>
