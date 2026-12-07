<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
requiereAdmin();

$msg = '';
global $CARRERAS, $TRIMESTRES;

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
    $todos = Storage::read('horarios');
    if (isset($todos[$indiceEditar])) {
        $registroEditar = $todos[$indiceEditar];
    }
}

if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        Storage::delete('horarios', (int)$_GET['eliminar']);
        header('Location: horarios.php?msg=eliminado');
        exit;
    } else {
        $msg = 'Token de seguridad inválido.';
    }
}

if (isset($_POST['guardar_horario'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $dias = isset($_POST['dias']) && is_array($_POST['dias']) ? implode(', ', $_POST['dias']) : '';
        $registro = array(
            'programa' => isset($_POST['programa']) ? $_POST['programa'] : '',
            'trimestre' => isset($_POST['trimestre']) ? $_POST['trimestre'] : '',
            'asignatura' => isset($_POST['asignatura']) ? $_POST['asignatura'] : '',
            'dias' => $dias,
            'hora_inicio' => isset($_POST['hora_inicio']) ? $_POST['hora_inicio'] : '',
            'hora_fin' => isset($_POST['hora_fin']) ? $_POST['hora_fin'] : '',
            'aula' => isset($_POST['aula']) ? $_POST['aula'] : '',
            'profesor' => isset($_POST['profesor']) ? $_POST['profesor'] : ''
        );
        if ($modoEditar && $indiceEditar !== null) {
            Storage::update('horarios', $indiceEditar, $registro);
            $msg = 'Horario actualizado.';
            $todos = Storage::read('horarios');
            if (isset($todos[$indiceEditar])) {
                $registroEditar = $todos[$indiceEditar];
            }
        } else {
            Storage::append('horarios', $registro);
            $msg = 'Horario creado.';
        }
    }
}

$diasSemana = array('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado');
$horarios = Storage::read('horarios');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Horarios - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Menú</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php" class="activo">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="textos.php">Textos</a></li>
                            <li><a href="pensum.php">Pensum</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Horarios de Cursado</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="horarios.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="indice_editar" value="<?php echo $modoEditar ? $indiceEditar : ''; ?>">
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Programa / Carrera</label>
                        <select name="programa" required>
                            <option value="">Seleccione</option>
                            <?php
                            if (is_array($CARRERAS)) {
                                foreach ($CARRERAS as $c) {
                                    $sel = (isset($registroEditar['programa']) && $registroEditar['programa'] === $c) ? ' selected' : '';
                                    echo '<option value="' . h($c) . '"' . $sel . '>' . h($c) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label>Trimestre / Nivel</label>
                        <select name="trimestre" required>
                            <option value="">Seleccione</option>
                            <?php
                            if (is_array($TRIMESTRES)) {
                                foreach ($TRIMESTRES as $t) {
                                    $sel = (isset($registroEditar['trimestre']) && $registroEditar['trimestre'] === $t) ? ' selected' : '';
                                    echo '<option value="' . h($t) . '"' . $sel . '>' . h($t) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="campo">
                    <label>Asignatura / Materia</label>
                    <input type="text" name="asignatura" value="<?php echo isset($registroEditar['asignatura']) ? h($registroEditar['asignatura']) : ''; ?>" required>
                </div>
                <div class="campo">
                    <label>Día(s) de la semana</label>
                    <div class="check-dias">
                        <?php
                        $diasGuardados = isset($registroEditar['dias']) ? $registroEditar['dias'] : '';
                        foreach ($diasSemana as $d) {
                            $marcado = (strpos($diasGuardados, $d) !== false) ? ' checked' : '';
                            echo '<label><input type="checkbox" name="dias[]" value="' . h($d) . '"' . $marcado . '> ' . h($d) . '</label>';
                        }
                        ?>
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Hora inicio</label>
                        <input type="time" name="hora_inicio" value="<?php echo isset($registroEditar['hora_inicio']) ? h($registroEditar['hora_inicio']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Hora fin</label>
                        <input type="time" name="hora_fin" value="<?php echo isset($registroEditar['hora_fin']) ? h($registroEditar['hora_fin']) : ''; ?>" required>
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Aula / Laboratorio / Enlace virtual</label>
                        <input type="text" name="aula" value="<?php echo isset($registroEditar['aula']) ? h($registroEditar['aula']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Profesor asignado</label>
                        <input type="text" name="profesor" value="<?php echo isset($registroEditar['profesor']) ? h($registroEditar['profesor']) : ''; ?>" required>
                    </div>
                </div>
                <button type="submit" name="guardar_horario" class="btn-guardar"><?php echo $modoEditar ? 'Actualizar' : 'Guardar'; ?></button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Programa</th><th>Trimestre</th><th>Asignatura</th><th>Días</th><th>Horario</th><th>Aula</th><th>Profesor</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (is_array($horarios) && count($horarios) > 0) {
                        foreach ($horarios as $i => $h) {
                            echo '<tr>';
                            echo '<td>' . h(isset($h['programa']) ? $h['programa'] : '') . '</td>';
                            echo '<td>' . h(isset($h['trimestre']) ? $h['trimestre'] : '') . '</td>';
                            echo '<td>' . h(isset($h['asignatura']) ? $h['asignatura'] : '') . '</td>';
                            echo '<td>' . h(isset($h['dias']) ? $h['dias'] : '') . '</td>';
                            echo '<td>' . h(isset($h['hora_inicio']) ? $h['hora_inicio'] : '') . ' - ' . h(isset($h['hora_fin']) ? $h['hora_fin'] : '') . '</td>';
                            echo '<td>' . h(isset($h['aula']) ? $h['aula'] : '') . '</td>';
                            echo '<td>' . h(isset($h['profesor']) ? $h['profesor'] : '') . '</td>';
                            echo '<td class="acciones">';
                            echo '<a href="horarios.php?editar=' . $i . '">Editar</a>';
                            echo '<a href="horarios.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '" class="eliminar" onclick="return confirm(\'¿Eliminar este registro?\')">Eliminar</a>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="8">Sin horarios registrados.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>