<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository;

$msg = '';

$modoEditar = false;
$indiceEditar = null;
$registroEditar = array();

if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $indiceEditar = (int)$_GET['editar'];
    $modoEditar = true;
}
if (isset($_POST['indice_editar']) && is_numeric($_POST['indice_editar'])) {
    $indiceEditar = (int)$_POST['indice_editar'];
    $modoEditar = true;
}
if ($modoEditar && $indiceEditar !== null) {
    $todos = $repository->read('eventos');
    if (isset($todos[$indiceEditar])) {
        $registroEditar = $todos[$indiceEditar];
    }
}

if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        $repository->delete('eventos', (int)$_GET['eliminar']);
        header('Location: eventos.php?msg=eliminado');
        exit;
    } else {
        $msg = 'Token de seguridad inválido.';
    }
}

if (isset($_POST['guardar_evento'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $registro = array(
            'titulo' => isset($_POST['titulo']) ? $_POST['titulo'] : '',
            'categoria' => isset($_POST['categoria']) ? $_POST['categoria'] : '',
            'fecha_inicio' => isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : '',
            'fecha_fin' => isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : '',
            'horario' => isset($_POST['horario']) ? $_POST['horario'] : '',
            'lugar' => isset($_POST['lugar']) ? $_POST['lugar'] : '',
            'descripcion' => isset($_POST['descripcion']) ? $_POST['descripcion'] : ''
        );
        if ($modoEditar && $indiceEditar !== null) {
            $repository->update('eventos', $indiceEditar, $registro);
            $msg = 'Evento actualizado.';
            $todos = $repository->read('eventos');
            if (isset($todos[$indiceEditar])) {
                $registroEditar = $todos[$indiceEditar];
            }
        } else {
            $repository->append('eventos', $registro);
            $msg = 'Evento creado.';
        }
    }
}

$categorias = array('Día de clase / Hábil', 'Académico', 'Inscripción', 'Examen', 'Feriado', 'Sin clases', 'Charla/Taller');
$eventos = $repository->read('eventos');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eventos - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Menú</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php" class="activo">Calendario / Eventos</a></li>
                <li><a href="servicios-academicos.php">Servicios académicos (PDFs)</a></li>
                <li><a href="textos.php">Textos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Almanaque de Eventos / Calendario</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <p style="color:#5a6a7a; max-width:820px;">Marca aquí los días del calendario académico: días de clase/hábiles, feriados, exámenes, inscripciones y actividades. Estos eventos se muestran en la página pública <strong>Calendario Académico</strong>.</p>
            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="eventos.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="indice_editar" value="<?php echo $modoEditar ? $indiceEditar : ''; ?>">
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Título del evento</label>
                        <input type="text" name="titulo" value="<?php echo isset($registroEditar['titulo']) ? h($registroEditar['titulo']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Categoría</label>
                        <select name="categoria" required>
                            <option value="">Seleccione</option>
                            <?php
                            foreach ($categorias as $cat) {
                                $sel = (isset($registroEditar['categoria']) && $registroEditar['categoria'] === $cat) ? ' selected' : '';
                                echo '<option value="' . h($cat) . '"' . $sel . '>' . h($cat) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Fecha inicio</label>
                        <input type="date" name="fecha_inicio" value="<?php echo isset($registroEditar['fecha_inicio']) ? h($registroEditar['fecha_inicio']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Fecha fin</label>
                        <input type="date" name="fecha_fin" value="<?php echo isset($registroEditar['fecha_fin']) ? h($registroEditar['fecha_fin']) : ''; ?>">
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Horario</label>
                        <input type="text" name="horario" value="<?php echo isset($registroEditar['horario']) ? h($registroEditar['horario']) : ''; ?>">
                    </div>
                    <div class="campo">
                        <label>Lugar / Modalidad</label>
                        <input type="text" name="lugar" value="<?php echo isset($registroEditar['lugar']) ? h($registroEditar['lugar']) : ''; ?>">
                    </div>
                </div>
                <div class="campo">
                    <label>Descripción corta</label>
                    <textarea name="descripcion" rows="3"><?php echo isset($registroEditar['descripcion']) ? h($registroEditar['descripcion']) : ''; ?></textarea>
                </div>
                <button type="submit" name="guardar_evento" class="btn-guardar"><?php echo $modoEditar ? 'Actualizar' : 'Guardar'; ?></button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Título</th><th>Categoría</th><th>Fecha inicio</th><th>Fecha fin</th><th>Horario</th><th>Lugar</th><th>Descripción</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (is_array($eventos) && count($eventos) > 0) {
                        foreach ($eventos as $i => $e) {
                            if (!is_array($e)) {
                                continue;
                            }
                            echo '<tr>';
                            echo '<td>' . h(isset($e['titulo']) ? $e['titulo'] : '') . '</td>';
                            echo '<td>' . h(isset($e['categoria']) ? $e['categoria'] : '') . '</td>';
                            echo '<td>' . h(isset($e['fecha_inicio']) ? $e['fecha_inicio'] : '') . '</td>';
                            echo '<td>' . h(isset($e['fecha_fin']) ? $e['fecha_fin'] : '') . '</td>';
                            echo '<td>' . h(isset($e['horario']) ? $e['horario'] : '') . '</td>';
                            echo '<td>' . h(isset($e['lugar']) ? $e['lugar'] : '') . '</td>';
                            echo '<td>' . h(isset($e['descripcion']) ? $e['descripcion'] : '') . '</td>';
                            echo '<td class="acciones">';
                            echo '<a href="eventos.php?editar=' . $i . '">Editar</a>';
                            echo '<a href="eventos.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '" class="eliminar" onclick="return confirm(\'¿Eliminar este registro?\')">Eliminar</a>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="8">Sin eventos registrados.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>