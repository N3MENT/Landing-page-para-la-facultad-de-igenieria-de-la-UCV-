<?php
/**
 * Manejador Global de Errores y Excepciones
 * Facultad de Ingeniería UCV
 * 
 * Proporciona graceful degradation, páginas de error corporativas
 * y registro centralizado de errores críticos sin exponer trazas
 * ni credenciales al usuario final.
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/functions.php';

/**
 * Registrar error en el log de auditoría
 */
function system_error_log($tipo, $mensaje, $archivo = '', $linea = 0, $contexto = array()) {
    $log_entry = array(
        'tipo' => $tipo,
        'mensaje' => $mensaje,
        'archivo' => $archivo,
        'linea' => $linea,
        'contexto' => $contexto,
        'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'UNKNOWN',
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
        'fecha' => date('Y-m-d H:i:s')
    );

    $log_file = defined('DATA_DIR') ? DATA_DIR . 'system_errors.log' : dirname(__FILE__) . '/../data/system_errors.log';
    $linea_log = sprintf("[%s] [%s] IP: %s | %s:%d | %s\n",
        $log_entry['fecha'],
        $log_entry['tipo'],
        $log_entry['ip'],
        $log_entry['archivo'],
        $log_entry['linea'],
        $log_entry['mensaje']
    );

    @error_log($linea_log, 3, $log_file);

    // También intentar escribir en tabla de auditoría si existe el repositorio
    global $repository;
    if (isset($repository) && method_exists($repository, 'append')) {
        $repository->append('system_errors', $log_entry);
    }
}

/**
 * Manejador de excepciones no capturadas
 */
function exception_handler($exception) {
    $tipo = get_class($exception);
    $mensaje = $exception->getMessage();
    $archivo = $exception->getFile();
    $linea = $exception->getLine();

    system_error_log('EXCEPTION', $mensaje, $archivo, $linea, array(
        'clase' => $tipo,
        'trace' => $exception->getTraceAsString()
    ));

    // No mostrar detalles técnicos al usuario
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (!headers_sent()) {
        render_error_page(500, 'Error interno del servidor', 'Ocurrió un error inesperado. El equipo técnico ha sido notificado.');
    } else {
        echo '<div style="background:#fee;color:#900;padding:12px;margin:10px;border:1px solid #c00;border-radius:6px;font-family:Arial,sans-serif;">Ocurrió un error inesperado. Intente recargar la página.</div>';
    }
    exit;
}

/**
 * Manejador de errores de PHP (set_error_handler)
 * Firma estándar de 4 parámetros (PHP 8+ compatible).
 */
function error_handler($numero, $mensaje, $archivo, $linea) {
    // Respetar el operador @ (error silenciado)
    if (!(error_reporting() & $numero)) {
        return false;
    }

    // Evitar recursión infinita si el propio handler falla
    static $en_manejo = false;
    if ($en_manejo) {
        return true;
    }
    $en_manejo = true;

    system_error_log('PHP_ERROR', $mensaje, $archivo, $linea, array(
        'numero' => $numero,
        'tipo' => 'error'
    ));

    // Errores fatales/usuario: mostrar página 500
    $fatales = array(E_USER_ERROR, E_RECOVERABLE_ERROR);
    if (in_array($numero, $fatales)) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        render_error_page(500, 'Error interno del servidor', 'Ocurrió un error inesperado. El equipo técnico ha sido notificado.');
        exit;
    }

    $en_manejo = false;

    // Warnings/notices: registrar pero no romper la página
    return true;
}

/**
 * Manejador de errores fatales (shutdown)
 */
function fatal_error_handler() {
    static $en_manejo = false;
    if ($en_manejo) {
        return;
    }
    $en_manejo = true;

    $error = error_get_last();
    if ($error !== null && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR))) {
        system_error_log('FATAL_ERROR', $error['message'], $error['file'], $error['line'], array('tipo' => 'fatal'));
        if (!headers_sent()) {
            http_response_code(500);
            render_error_page(500, 'Error crítico del sistema', 'El servidor encontró un error crítico. Por favor intente más tarde.');
        }
    }
    $en_manejo = false;
}

/**
 * Renderizar página de error corporativa
 */
function render_error_page($codigo, $titulo, $mensaje) {
    $app_name = defined('APP_NAME') ? APP_NAME : 'Facultad de Ingeniería';
    $base_url = defined('BASE_URL') ? BASE_URL : '';

    // Cabeceras de seguridad para evitar mostrar información sensible
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');

    $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Error {$codigo} - {$app_name}</title>
    <link rel="stylesheet" href="{$base_url}assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', 'Roboto', Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, var(--azul-profundo, #0a1f33) 0%, var(--pizarra, #34495e) 100%);
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .error-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }
        .error-code {
            font-size: 6rem;
            font-weight: 800;
            color: var(--azul-claro, #3d7ea6);
            margin: 0;
        }
        .error-title {
            font-size: 1.5rem;
            margin: 15px 0 10px;
            color: #fff;
        }
        .error-message {
            color: rgba(255,255,255,0.8);
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 25px;
        }
        .btn-home {
            display: inline-block;
            padding: 12px 30px;
            background: var(--azul-claro, #3d7ea6);
            color: #fff;
            border: none;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
        }
        .btn-home:hover {
            background: #fff;
            color: var(--azul-profundo, #0a1f33);
            transform: translateY(-2px);
        }
        .escudo {
            width: 60px;
            height: 60px;
            border: 3px solid var(--azul-claro, #3d7ea6);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="escudo">[ESPACIO_ESCUDO_ISOTIPO]</div>
        <div class="error-code">{$codigo}</div>
        <div class="error-title">{$titulo}</div>
        <div class="error-message">{$mensaje}</div>
        <a href="{$base_url}index.php" class="btn-home">Volver al Inicio</a>
    </div>
</body>
</html>
HTML;

    echo $html;
}

/**
 * Manejador de 404 personalizado
 */
function render_404_page() {
    $app_name = defined('APP_NAME') ? APP_NAME : 'Facultad de Ingeniería';
    $base_url = defined('BASE_URL') ? BASE_URL : '';

    http_response_code(404);
    header('X-Content-Type-Options: nosniff');

    $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Página no encontrada - {$app_name}</title>
    <link rel="stylesheet" href="{$base_url}assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', 'Roboto', Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, var(--azul-profundo, #0a1f33) 0%, var(--pizarra, #34495e) 100%);
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .error-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }
        .error-code {
            font-size: 6rem;
            font-weight: 800;
            color: var(--azul-claro, #3d7ea6);
            margin: 0;
        }
        .error-title {
            font-size: 1.5rem;
            margin: 15px 0 10px;
            color: #fff;
        }
        .error-message {
            color: rgba(255,255,255,0.8);
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 25px;
        }
        .btn-home {
            display: inline-block;
            padding: 12px 30px;
            background: var(--azul-claro, #3d7ea6);
            color: #fff;
            border: none;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
        }
        .btn-home:hover {
            background: #fff;
            color: var(--azul-profundo, #0a1f33);
            transform: translateY(-2px);
        }
        .escudo {
            width: 60px;
            height: 60px;
            border: 3px solid var(--azul-claro, #3d7ea6);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="escudo">[ESPACIO_ESCUDO_ISOTIPO]</div>
        <div class="error-code">404</div>
        <div class="error-title">Página no encontrada</div>
        <div class="error-message">La página que buscas no existe o ha sido movida.</div>
        <a href="{$base_url}index.php" class="btn-home">Volver al Inicio</a>
    </div>
</body>
</html>
HTML;

    echo $html;
}

// Registrar manejadores
set_exception_handler('exception_handler');
set_error_handler('error_handler');
register_shutdown_function('fatal_error_handler');
?>