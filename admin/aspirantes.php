<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

$repository = RepositoryFactory::getRepository();
// El formulario p blico guarda en 'contactos'; 'inscripciones' es legacy local
$inscripciones = $repository->read('contactos');
if (!is_array($inscripciones) || count($inscripciones) === 0) {
    $legacy = $repository->read('inscripciones');
    if (is_array($legacy) && count($legacy) > 0) {
        $inscripciones = $legacy;
    }
}
if (!is_array($inscripciones)) {
    $inscripciones = array();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aspirantes Registrados - Panel Docente</title>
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
            <h1>Aspirantes Registrados</h1>
            <a class="btn-volver" href="index.php">← Volver al panel</a>
            <a class="btn-csv" href="aspirantes_csv.php?csrf_token=<?php echo csrfToken(); ?>">Exportar a CSV</a>

            <?php
            if (!is_array($inscripciones) || count($inscripciones) === 0) {
                echo '<p class="vacio">No hay inscripciones registradas aún.</p>';
            } else {
                echo '<table>';
                echo '<thead><tr>';
                echo '<th>Nro. Solicitud</th>';
                echo '<th>Fecha / Hora</th>';
                echo '<th>Nombre y Apellidos</th>';
                echo '<th>Documento</th>';
                echo '<th>Correo</th>';
                echo '<th>Teléfono</th>';
                echo '<th>Programa</th>';
                echo '<th>Modalidad</th>';
                echo '<th>Turno</th>';
                echo '<th>Trimestre</th>';
                echo '<th>IP</th>';
                echo '</tr></thead><tbody>';
                foreach ($inscripciones as $ins) {
                    if (!is_array($ins)) {
                        continue;
                    }
                    $nombreIns = isset($ins['nombre']) && $ins['nombre'] !== ''
                        ? $ins['nombre']
                        : (isset($ins['nombre_completo']) ? $ins['nombre_completo'] : '');
                    $mensajeIns = isset($ins['mensaje']) ? $ins['mensaje'] : (isset($ins['comentarios_consulta']) ? $ins['comentarios_consulta'] : '');
                    echo '<tr>';
                    echo '<td>' . h(isset($ins['numero_solicitud']) ? $ins['numero_solicitud'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['fecha']) ? $ins['fecha'] : (isset($ins['fecha_hora']) ? $ins['fecha_hora'] : '')) . '</td>';
                    echo '<td>' . h($nombreIns) . '</td>';
                    echo '<td>' . h(isset($ins['tipo_documento']) ? $ins['tipo_documento'] : '') . ' ' . h(isset($ins['numero_documento']) ? $ins['numero_documento'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['email']) ? $ins['email'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['telefono']) ? $ins['telefono'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['programa_interes']) ? $ins['programa_interes'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['modalidad_preferida']) ? $ins['modalidad_preferida'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['turno_preferido']) ? $ins['turno_preferido'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['trimestre_ingreso']) ? $ins['trimestre_ingreso'] : '') . '</td>';
                    echo '<td>' . h(isset($ins['ip']) ? $ins['ip'] : '') . '</td>';
                    echo '</tr>';
                    if ($mensajeIns !== '') {
                        echo '<tr><td colspan="11" style="font-size:.85rem;color:#556;padding:4px 10px 12px;"><strong>Mensaje:</strong> ' . h($mensajeIns) . '</td></tr>';
                    }
                }
                echo '</tbody></table>';
            }
            ?>
        </main>
    </div>
</body>
</html>