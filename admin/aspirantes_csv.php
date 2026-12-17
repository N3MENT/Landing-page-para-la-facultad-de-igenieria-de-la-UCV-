<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
require_once dirname(__FILE__) . '/../includes/repository.php';
require_once dirname(__FILE__) . '/../includes/bootstrap.php';
requiereAdmin();

// CSRF obligatorio: sin token v lido se descarga la exportaci n
if (!isset($_GET['csrf_token']) || !verificarCsrf($_GET['csrf_token'])) {
    header('Location: aspirantes.php?error=csrf');
    exit;
}

$repository = RepositoryFactory::getRepository();
// Los contactos del formulario p blico se guardan bajo 'contactos';
// se mantiene 'inscripciones' como respaldo de datos legacy locales.
$inscripciones = $repository->read('contactos');
if (!is_array($inscripciones) || count($inscripciones) === 0) {
    $legacy = $repository->read('inscripciones');
    if (is_array($legacy) && count($legacy) > 0) {
        $inscripciones = $legacy;
    }
}

/**
 * Neutraliza inyecci n de f rmulas en CSV (=, +, -, @, tabulador).
 * Previene que Excel/Sheets ejecute contenido manipulado al abrir el archivo.
 */
function csv_seguro($valor) {
    $valor = (string)$valor;
    if ($valor !== '' && in_array($valor[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
        return "'" . $valor;
    }
    return $valor;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="aspirantes_' . date('Ymd_His') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$salida = fopen('php://output', 'w');
fputcsv($salida, array(
    'Nro. Solicitud', 'Fecha / Hora', 'Nombre y Apellidos', 'Tipo Documento',
    'Número Documento', 'Correo', 'Teléfono', 'Programa de Interés',
    'Modalidad', 'Turno', 'Trimestre Ingreso', 'Nivel Educativo Previo',
    'Institución Procedencia', 'Perfil Aspirante', 'Comentarios', 'IP'
));

if (is_array($inscripciones)) {
    foreach ($inscripciones as $ins) {
        if (!is_array($ins)) {
            continue;
        }
        $fila = array(
            isset($ins['numero_solicitud']) ? $ins['numero_solicitud'] : '',
            isset($ins['fecha_hora']) ? $ins['fecha_hora'] : '',
            isset($ins['nombre']) && $ins['nombre'] !== '' ? $ins['nombre'] : (isset($ins['nombre_completo']) ? $ins['nombre_completo'] : ''),
            isset($ins['tipo_documento']) ? $ins['tipo_documento'] : '',
            isset($ins['numero_documento']) ? $ins['numero_documento'] : '',
            isset($ins['email']) ? $ins['email'] : '',
            isset($ins['telefono']) ? $ins['telefono'] : '',
            isset($ins['programa_interes']) ? $ins['programa_interes'] : '',
            isset($ins['modalidad_preferida']) ? $ins['modalidad_preferida'] : '',
            isset($ins['turno_preferido']) ? $ins['turno_preferido'] : '',
            isset($ins['trimestre_ingreso']) ? $ins['trimestre_ingreso'] : '',
            isset($ins['nivel_educativo_previo']) ? $ins['nivel_educativo_previo'] : '',
            isset($ins['institucion_procedencia']) ? $ins['institucion_procedencia'] : '',
            isset($ins['perfil_aspirante']) ? $ins['perfil_aspirante'] : '',
            isset($ins['comentarios_consulta']) ? $ins['comentarios_consulta'] : (isset($ins['mensaje']) ? $ins['mensaje'] : ''),
            isset($ins['ip']) ? $ins['ip'] : ''
        );
        fputcsv($salida, array_map('csv_seguro', $fila));
    }
}
fclose($salida);
exit;
?>