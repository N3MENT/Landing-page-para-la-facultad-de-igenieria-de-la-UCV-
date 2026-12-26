<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CARRERAS, $TRIMESTRES;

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
    $todos = $repository->read('horarios');
    if (is_array($todos) && isset($todos[$indiceEditar]) && is_array($todos[$indiceEditar])) {
        $registroEditar = $todos[$indiceEditar];
    }
}

if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        $repository->delete('horarios', (int)$_GET['eliminar']);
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
        $programa = isset($_POST['programa']) ? trim($_POST['programa']) : '';
        if ($programa !== '' && strpos($programa, '{{') === false) {
            $saved_carreras = $repository->read('config_carreras');
            if (!is_array($saved_carreras)) {
                $saved_carreras = is_array($CARRERAS) ? $CARRERAS : array();
            }
            $saved_carreras = array_values(array_filter($saved_carreras, function($item) {
                return is_string($item) && strpos($item, '{{') === false && trim($item) !== '';
            }));
            if (!in_array($programa, $saved_carreras, true)) {
                $saved_carreras[] = $programa;
                $repository->write('config_carreras', $saved_carreras);
                $CARRERAS = $saved_carreras;
            }
        }

        $dias = isset($_POST['dias']) && is_array($_POST['dias']) ? implode(', ', $_POST['dias']) : '';

        // Guardar también el trimestre en el historial si es nuevo
        $trimestre = isset($_POST['trimestre']) ? trim($_POST['trimestre']) : '';
        if ($trimestre !== '' && strpos($trimestre, '{{') === false) {
            $saved_trimestres = $repository->read('config_trimestres');
            if (!is_array($saved_trimestres)) {
                $saved_trimestres = is_array($TRIMESTRES) ? $TRIMESTRES : array();
            }
            $saved_trimestres = array_values(array_filter($saved_trimestres, function($item) {
                return is_string($item) && strpos($item, '{{') === false && trim($item) !== '';
            }));
            if (!in_array($trimestre, $saved_trimestres, true)) {
                $saved_trimestres[] = $trimestre;
                $repository->write('config_trimestres', $saved_trimestres);
                $TRIMESTRES = $saved_trimestres;
            }
        }

        $registro = array(
            'programa' => $programa,
            'trimestre' => $trimestre,
            'asignatura' => isset($_POST['asignatura']) ? $_POST['asignatura'] : '',
            'dias' => $dias,
            'hora_inicio' => isset($_POST['hora_inicio']) ? $_POST['hora_inicio'] : '',
            'hora_fin' => isset($_POST['hora_fin']) ? $_POST['hora_fin'] : '',
            'aula' => isset($_POST['aula']) ? $_POST['aula'] : '',
            'profesor' => isset($_POST['profesor']) ? $_POST['profesor'] : ''
        );
        if ($modoEditar && $indiceEditar !== null) {
            $repository->update('horarios', $indiceEditar, $registro);
            $msg = 'Horario actualizado.';
            $todos = $repository->read('horarios');
            if (isset($todos[$indiceEditar])) {
                $registroEditar = $todos[$indiceEditar];
            }
        } else {
            $repository->append('horarios', $registro);
            $msg = 'Horario creado.';
        }
    }
}

$diasSemana = array('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado');
$horarios = $repository->read('horarios');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
                <li><a href="eventos.php">Calendario / Eventos</a></li>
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
            <h1>Horarios de Cursado</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="horarios.php">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="indice_editar" value="<?php echo $modoEditar ? $indiceEditar : ''; ?>">
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Programa / Carrera</label>
                        <input type="text" name="programa" list="carreras_list" value="<?php echo isset($registroEditar['programa']) ? h($registroEditar['programa']) : ''; ?>" placeholder="Escriba o seleccione una carrera" required autocomplete="off">
                        <datalist id="carreras_list">
                            <?php
                            if (is_array($CARRERAS)) {
                                foreach ($CARRERAS as $c) {
                                    if (strpos($c, '{{') === false) {
                                        echo '<option value="' . h($c) . '">';
                                    }
                                }
                            }
                            ?>
                        </datalist>
                    </div>
                    <div class="campo">
                        <label>Trimestre / Nivel</label>
                        <input type="text" name="trimestre" list="trimestres_list" value="<?php echo isset($registroEditar['trimestre']) ? h($registroEditar['trimestre']) : ''; ?>" placeholder="Escriba o seleccione un trimestre" required autocomplete="off">
                        <datalist id="trimestres_list">
                            <?php
                            if (is_array($TRIMESTRES)) {
                                foreach ($TRIMESTRES as $t) {
                                    if (strpos($t, '{{') === false) {
                                        echo '<option value="' . h($t) . '">';
                                    }
                                }
                            }
                            ?>
                        </datalist>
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
                        $diasGuardados = (isset($registroEditar['dias']) && is_string($registroEditar['dias'])) ? $registroEditar['dias'] : '';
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
                            if (!is_array($h)) {
                                continue;
                            }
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
                            echo '<a href="#" class="eliminar btn-eliminar" data-url="horarios.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '">Eliminar</a>';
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

    <!-- Modal de confirmación de eliminación -->
    <div id="modal-eliminar" class="modal-overlay" style="display:none;">
        <div class="modal-caja" role="dialog" aria-modal="true" aria-labelledby="modal-titulo">
            <div class="modal-icono">&#9888;</div>
            <h3 id="modal-titulo">¿Eliminar este registro?</h3>
            <p class="modal-texto">Esta acción no se puede deshacer. El horario será eliminado permanentemente.</p>
            <div class="modal-botones">
                <button type="button" id="modal-confirmar" class="btn-modal btn-modal-peligro">Eliminar</button>
                <button type="button" id="modal-cancelar" class="btn-modal btn-modal-secundario">Cancelar</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var modal = document.getElementById('modal-eliminar');
        var btnConfirmar = document.getElementById('modal-confirmar');
        var btnCancelar = document.getElementById('modal-cancelar');
        var urlPendiente = '';

        function abrirModal(url) {
            urlPendiente = url;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function cerrarModal() {
            modal.style.display = 'none';
            urlPendiente = '';
            document.body.style.overflow = '';
        }

        document.querySelectorAll('.btn-eliminar').forEach(function (enlace) {
            enlace.addEventListener('click', function (e) {
                e.preventDefault();
                abrirModal(enlace.getAttribute('data-url'));
            });
        });
        btnConfirmar.addEventListener('click', function () {
            if (urlPendiente) { window.location.href = urlPendiente; }
        });
        btnCancelar.addEventListener('click', cerrarModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { cerrarModal(); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { cerrarModal(); }
        });
    })();
    </script>
</body>
</html>