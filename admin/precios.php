<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

global $repository, $CARRERAS;

$msg = '';

$modoEditar = false;
$indiceEditar = null;
$registroEditar = array();

// Cargar registro para editar (desde GET o desde POST del formulario)
if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $indiceEditar = (int)$_GET['editar'];
    $modoEditar = true;
}
if (isset($_POST['indice_editar']) && is_numeric($_POST['indice_editar'])) {
    $indiceEditar = (int)$_POST['indice_editar'];
    $modoEditar = true;
}
if ($modoEditar && $indiceEditar !== null) {
    $todos = $repository->read('precios');
    if (isset($todos[$indiceEditar])) {
        $registroEditar = $todos[$indiceEditar];
    }
}

// Eliminar con CSRF
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (isset($_GET['csrf_token']) && verificarCsrf($_GET['csrf_token'])) {
        $repository->delete('precios', (int)$_GET['eliminar']);
        header('Location: precios.php?msg=eliminado');
        exit;
    } else {
        $msg = 'Token de seguridad inválido.';
    }
}

// Guardar
if (isset($_POST['guardar_precio'])) {
    if (!isset($_POST['csrf_token']) || !verificarCsrf($_POST['csrf_token'])) {
        $msg = 'Token de seguridad inválido.';
    } else {
        $registro = array(
            'programa' => isset($_POST['programa']) ? $_POST['programa'] : '',
            'trimestre' => isset($_POST['trimestre']) ? $_POST['trimestre'] : '',
            'matricula' => isset($_POST['matricula']) ? $_POST['matricula'] : '',
            'cuota' => isset($_POST['cuota']) ? $_POST['cuota'] : '',
            'moneda' => isset($_POST['moneda']) ? $_POST['moneda'] : '',
            'descuento' => isset($_POST['descuento']) ? $_POST['descuento'] : '',
            'vigencia' => isset($_POST['vigencia']) ? $_POST['vigencia'] : ''
        );
        if ($modoEditar && $indiceEditar !== null) {
            $repository->update('precios', $indiceEditar, $registro);
            $msg = 'Precio actualizado.';
            // Volver a leer para que el formulario muestre el valor nuevo
            $todos = $repository->read('precios');
            if (isset($todos[$indiceEditar])) {
                $registroEditar = $todos[$indiceEditar];
            }
        } else {
            $repository->append('precios', $registro);
            $msg = 'Precio creado.';
        }
    }
}

$precios = $repository->read('precios');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Precios Trimestrales - Panel Docente</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Menú</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Eventos</a></li>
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
            <h1>Precios Trimestrales</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <?php if ($msg): ?><div class="<?php echo strpos($msg, 'inválido') !== false ? 'msg-error' : 'msg'; ?>"><?php echo h($msg); ?></div><?php endif; ?>

            <form method="post" action="precios.php">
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
                        <label>Trimestre / Período</label>
                        <input type="text" name="trimestre" value="<?php echo isset($registroEditar['trimestre']) ? h($registroEditar['trimestre']) : ''; ?>" required>
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Valor Matrícula</label>
                        <input type="text" name="matricula" value="<?php echo isset($registroEditar['matricula']) ? h($registroEditar['matricula']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Cuota / Arancel Trimestral</label>
                        <input type="text" name="cuota" value="<?php echo isset($registroEditar['cuota']) ? h($registroEditar['cuota']) : ''; ?>" required>
                    </div>
                </div>
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Moneda</label>
                        <input type="text" name="moneda" value="<?php echo isset($registroEditar['moneda']) ? h($registroEditar['moneda']) : ''; ?>" required>
                    </div>
                    <div class="campo">
                        <label>Descuento / Beca (%)</label>
                        <input type="text" name="descuento" value="<?php echo isset($registroEditar['descuento']) ? h($registroEditar['descuento']) : ''; ?>">
                    </div>
                </div>
                <div class="campo">
                    <label>Vigencia</label>
                    <input type="text" name="vigencia" value="<?php echo isset($registroEditar['vigencia']) ? h($registroEditar['vigencia']) : ''; ?>">
                </div>
                <button type="submit" name="guardar_precio" class="btn-guardar"><?php echo $modoEditar ? 'Actualizar' : 'Guardar'; ?></button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Programa</th><th>Trimestre</th><th>Matrícula</th><th>Cuota</th><th>Moneda</th><th>Desc.</th><th>Vigencia</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (is_array($precios) && count($precios) > 0) {
                        foreach ($precios as $i => $p) {
                            echo '<tr>';
                            echo '<td>' . h(isset($p['programa']) ? $p['programa'] : '') . '</td>';
                            echo '<td>' . h(isset($p['trimestre']) ? $p['trimestre'] : '') . '</td>';
                            echo '<td>' . h(isset($p['matricula']) ? $p['matricula'] : '') . '</td>';
                            echo '<td>' . h(isset($p['cuota']) ? $p['cuota'] : '') . '</td>';
                            echo '<td>' . h(isset($p['moneda']) ? $p['moneda'] : '') . '</td>';
                            echo '<td>' . h(isset($p['descuento']) ? $p['descuento'] : '') . '</td>';
                            echo '<td>' . h(isset($p['vigencia']) ? $p['vigencia'] : '') . '</td>';
                            echo '<td class="acciones">';
                            echo '<a href="precios.php?editar=' . $i . '">Editar</a>';
                            echo '<a href="precios.php?eliminar=' . $i . '&csrf_token=' . csrfToken() . '" class="eliminar" onclick="return confirm(\'¿Eliminar este registro?\')">Eliminar</a>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="8">Sin precios registrados.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>