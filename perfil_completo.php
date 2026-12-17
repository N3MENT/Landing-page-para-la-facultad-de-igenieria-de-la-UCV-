<?php
require_once dirname(__FILE__) . '/includes/functions.php';
require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perfil Completo - Facultad de Ingeniería</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Perfil</h3>
            <ul>
                <li><a href="index.php">Inicio</a></li>
            </ul>
        </aside>
        <main class="admin-main">
            <h1>Perfil Completo</h1>
            <?php
            global $CONTENIDO;
            $fotoArchivo = isset($CONTENIDO['FOTO_PERSONA_ARCHIVO']) ? $CONTENIDO['FOTO_PERSONA_ARCHIVO'] : '';
            $urlFoto = archivo_url($fotoArchivo, 'perfiles');
            if ($urlFoto !== '') {
                echo '<p><img data-src="' . h($urlFoto) . '" alt="' . h(isset($CONTENIDO['NOMBRE_PERSONA']) ? $CONTENIDO['NOMBRE_PERSONA'] : 'Foto') . '" class="lazy" width="220" height="220" style="max-width:220px;border-radius:10px;border:1px solid #ddd;"></p>';
            }
            ?>
            <p><strong>Nombre:</strong> <?php echo placeholder('NOMBRE_PERSONA'); ?></p>
            <p><strong>Biografía:</strong></p>
            <blockquote><?php echo placeholder('BIOGRAFIA'); ?></blockquote>
            <h3>Bibliografía</h3>
            <?php
            global $CONTENIDO;
            $biblioArchivo = isset($CONTENIDO['BIBLIOGRAFIA_ARCHIVO']) ? $CONTENIDO['BIBLIOGRAFIA_ARCHIVO'] : '';
            $urlArchivo = archivo_url($biblioArchivo, 'bibliografias');
            $rutaArchivo = ($urlArchivo !== '' && strpos($urlArchivo, 'data/') === 0)
                ? dirname(__FILE__) . '/' . $urlArchivo
                : '';

            if ($urlArchivo !== '') {
                $ext = strtolower(pathinfo($biblioArchivo, PATHINFO_EXTENSION));
                // Para archivos de texto locales, mostrar contenido directamente
                if ($ext === 'txt' && $rutaArchivo !== '' && is_file($rutaArchivo)) {
                    $contenido = @file_get_contents($rutaArchivo);
                    if ($contenido !== false) {
                        echo '<pre style="background:#f4f4f4;padding:15px;border-radius:8px;margin:10px 0;white-space:pre-wrap;border:1px solid #ddd;">';
                        echo h($contenido);
                        echo '</pre>';
                    } else {
                        echo '<p><strong>Archivo de bibliografía:</strong> <a href="' . h($urlArchivo) . '" target="_blank">' . h($biblioArchivo) . '</a></p>';
                    }
                } else {
                    // Para PDFs, DOCs, etc.: mostrar en la página
                    if ($ext === 'pdf') {
                        echo '<iframe src="' . h($urlArchivo) . '" style="width:100%;height:600px;border:1px solid #ddd;border-radius:8px;"></iframe>';
                        echo '<p><a href="' . h($urlArchivo) . '" target="_blank">Abrir/descargar: ' . h($biblioArchivo) . '</a></p>';
                    } else {
                        echo '<p><strong>Archivo de bibliografía:</strong> <a href="' . h($urlArchivo) . '" target="_blank">' . h($biblioArchivo) . '</a></p>';
                    }
                }
            } else {
                // Fallback: mostrar texto antiguo si no hay archivo
                $biblio = isset($CONTENIDO['BIBLIOGRAFIA']) ? $CONTENIDO['BIBLIOGRAFIA'] : '';
                $items = explode("\n", $biblio);
                echo '<p><strong>Sin archivo subido.</strong></p>';
                if (count($items) > 0 && trim($items[0]) !== '') {
                    echo '<ul>';
                    foreach ($items as $item) {
                        if (trim($item) !== '') {
                            echo '<li>' . h(trim($item)) . '</li>';
                        }
                    }
                    echo '</ul>';
                }
            }
            ?>
            <br>
            <a href="index.php" style="color:var(--azul-claro);">← Volver al sitio</a>
        </main>
    </div>

</body>
</html>
