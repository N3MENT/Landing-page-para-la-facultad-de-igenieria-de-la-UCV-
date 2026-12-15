<?php
/**
 * diagnostico_servidor.php
 * Verificación de entorno en 1 minuto para servidores legacy (2000-2010)
 * Subir este archivo al servidor y acceder por navegador.
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnóstico de Servidor - Facultad de Ingeniería</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;max-width:800px;margin:30px;padding:20px;line-height:1.6;}
        h1{color:#0a1f33;border-bottom:2px solid #0a1f33;padding-bottom:10px;}
        .ok{color:#1b5e20;font-weight:bold;}
        .fail{color:#b00;font-weight:bold;}
        .warn{color:#b8860b;font-weight:bold;}
        table{border-collapse:collapse;width:100%;margin-top:15px;}
        th,td{border:1px solid #ddd;padding:8px;text-align:left;}
        th{background:#0a1f33;color:#fff;}
        tr:nth-child(even){background:#f4f6f8;}
        .alerta{background:#ffe6e6;padding:10px;border-radius:4px;margin:15px 0;}
        .exito{background:#e7f3e8;padding:10px;border-radius:4px;margin:15px 0;}
    </style>
</head>
<body>
    <h1>Diagnóstico de Servidor - Facultad de Ingeniería</h1>

    <?php if (!function_exists('phpversion')): ?>
        <div class="alerta">
            <h2 style="color:#b00;">NO SOPORTE PHP</h2>
            <p>Este servidor no ejecuta PHP. El sitio requiere PHP 5.2 o superior.</p>
            <p><strong>Solución:</strong> Contrate un plan de hosting con PHP o use un servidor diferente.</p>
        </div>
    <?php else: ?>
        <div class="exito">
            <h2 style="color:#1b5e20;">SOPORTE PHP DETECTADO</h2>
            <p>Versión de PHP: <strong><?php echo phpversion(); ?></strong></p>
        </div>

        <table>
            <tr><th>Característica</th><th>Estado</th><th>Detalle</th></tr>
            <tr>
                <td>PHP</td>
                <td class="<?php echo version_compare(phpversion(), '5.2.0', '>=') ? 'ok' : 'fail'; ?>">
                    <?php echo version_compare(phpversion(), '5.2.0', '>=') ? 'OK' : 'INSUFICIENTE'; ?>
                </td>
                <td><?php echo phpversion(); ?> (requerido: 5.2+)</td>
            </tr>
            <tr>
                <td>JSON (json_encode/json_decode)</td>
                <td class="<?php echo (function_exists('json_encode') && function_exists('json_decode')) ? 'ok' : 'warn'; ?>">
                    <?php echo (function_exists('json_encode') && function_exists('json_decode')) ? 'OK' : 'FALTA'; ?>
                </td>
                <td><?php echo (function_exists('json_encode') && function_exists('json_decode')) ? 'Disponible' : 'Usará fallback serialize()'; ?></td>
            </tr>
            <tr>
                <td>Sesiones (session_start)</td>
                <td class="<?php echo function_exists('session_start') ? 'ok' : 'fail'; ?>">
                    <?php echo function_exists('session_start') ? 'OK' : 'FALTA'; ?>
                </td>
                <td>Requerido para panel docente</td>
            </tr>
            <tr>
                <td>Bloqueo de archivos (flock)</td>
                <td class="<?php echo function_exists('flock') ? 'ok' : 'warn'; ?>">
                    <?php echo function_exists('flock') ? 'OK' : 'FALTA'; ?>
                </td>
                <td>Requerido para escritura segura en /data/</td>
            </tr>
            <tr>
                <td>MySQL (mysql_connect)</td>
                <td class="<?php echo function_exists('mysql_connect') ? 'ok' : 'info'; ?>">
                    <?php echo function_exists('mysql_connect') ? 'OK' : 'NO'; ?>
                </td>
                <td>Opcional (por defecto usa archivos JSON)</td>
            </tr>
            <tr>
                <td>write_file / file_put_contents</td>
                <td class="<?php echo function_exists('file_put_contents') ? 'ok' : 'fail'; ?>">
                    <?php echo function_exists('file_put_contents') ? 'OK' : 'FALTA'; ?>
                </td>
                <td>Requerido para guardar datos</td>
            </tr>
        </table>

        <h3>Prueba de escritura en /data/</h3>
        <?php
        $dataDir = __DIR__ . '/data/';
        $testFile = $dataDir . 'test_escritura.txt';
        $puedeEscribir = is_writable($dataDir);
        ?>
        <table>
            <tr><th>Prueba</th><th>Estado</th><th>Detalle</th></tr>
            <tr>
                <td>/data/ tiene permisos de escritura</td>
                <td class="<?php echo $puedeEscribir ? 'ok' : 'fail'; ?>">
                    <?php echo $puedeEscribir ? 'OK' : 'FALTA'; ?>
                </td>
                <td><?php echo $puedeEscribir ? 'El servidor puede crear archivos en /data/' : 'Asigne permisos de escritura a /data/ (chmod 777 o 707)' ?></td>
            </tr>
        </table>
        <?php if ($puedeEscribir): ?>
            <?php
            $resultado = @file_put_contents($testFile, 'prueba ' . time());
            if ($resultado !== false) {
                echo '<div class="exito"><p>✓ Prueba de escritura exitosa. Archivo creado: test_escritura.txt</p></div>';
                @unlink($testFile);
            } else {
                echo '<div class="alerta"><p>✗ No se pudo escribir en /data/ aunque tenga permisos de carpeta.</p></div>';
            }
            ?>
        <?php endif; ?>

        <h3>Recomendación</h3>
        <?php
        $todoOK = function_exists('phpversion') && version_compare(phpversion(), '5.2.0', '>=') &&
                  function_exists('session_start') && function_exists('file_put_contents');
        if ($todoOK && $puedeEscribir): ?>
            <div class="exito">
                <p><strong>El servidor cumple los requisitos mínimos.</strong> Puede subir el proyecto por FTP y funcionará.</p>
            </div>
        <?php else: ?>
            <div class="alerta">
                <p><strong>El servidor NO cumple todos los requisitos.</strong> Revise los puntos marcados como FALTA antes de desplegar.</p>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <p><small>Generado: <?php echo date('d/m/Y H:i:s'); ?></small></p>
</body>
</html>