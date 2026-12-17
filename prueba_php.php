<?php
// Archivo de prueba de 1 minuto para verificar soporte PHP
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prueba de soporte PHP</title>
</head>
<body>
    <h1>Prueba de servidor</h1>
    <?php if (function_exists('phpversion')): ?>
        <p style="color:green;"><strong>SÍ soporta PHP.</strong></p>
        <p>Versión de PHP: <?php echo phpversion(); ?></p>
        <p>JSON habilitado: <?php echo (function_exists('json_encode') ? 'Sí' : 'No'); ?></p>
        <p>Sesiones habilitadas: <?php echo (function_exists('session_start') ? 'Sí' : 'No'); ?></p>
        <p><a href="index.php">Ir a la landing page</a></p>
    <?php else: ?>
        <p style="color:red;"><strong>NO soporta PHP.</strong></p>
        <p>Este sitio requiere PHP 5.2 o superior para funcionar.</p>
    <?php endif; ?>
</body>
</html>