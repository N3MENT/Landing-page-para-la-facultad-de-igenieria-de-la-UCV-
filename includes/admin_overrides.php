<?php
/**
 * Overrides del Panel Docente sobre la vista normalizada de Supabase.
 *
 * v_modulos_contenido siembra valores en $CONTENIDO (y ModulosMap::aplicar()
 * los aplica al final del bootstrap). Para que las ediciones hechas desde
 * admin/*.php sobre esos campos surtan efecto en producción, se guardan
 * únicamente los campos modificados bajo la clave `admin_overrides` de
 * config_textos y se aplican DESPUÉS de ModulosMap::aplicar().
 *
 * Un override con valor vacío ('') también se aplica: permite borrar un
 * texto o una imagen sembrada desde el panel.
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

function admin_overrides_leer()
{
    global $repository;
    if (!isset($repository) || !is_object($repository)) {
        return array();
    }
    $datos = $repository->read('admin_overrides');
    if (!is_array($datos)) {
        return array();
    }
    // Ignorar entradas listadas (posicionales) y conservar solo pares clave=>valor
    $salida = array();
    foreach ($datos as $k => $v) {
        if (is_string($k) && is_scalar($v)) {
            $salida[$k] = $v;
        }
    }
    return $salida;
}

/**
 * Aplica los overrides sobre $CONTENIDO. Debe llamarse tras ModulosMap::aplicar().
 */
function admin_overrides_aplicar(&$contenido)
{
    foreach (admin_overrides_leer() as $clave => $valor) {
        $contenido[$clave] = $valor;
    }
}

/**
 * Guarda en `admin_overrides` los campos escalares que el panel haya cambiado
 * respecto al estado efectivo al inicio de la petición ($CONTENIDO_BASE).
 * Si un campo vuelve a coincidir con su valor efectivo, se retira el override.
 *
 * Llamar justo después de $repository->write('config_textos', $CONTENIDO).
 */
function admin_overrides_guardar_cambios($contenidoActual = null)
{
    global $CONTENIDO_BASE, $CONTENIDO, $repository;
    if (!isset($repository) || !is_object($repository)) {
        return false;
    }
    if ($contenidoActual === null) {
        $contenidoActual = $CONTENIDO;
    }
    if (!is_array($contenidoActual)) {
        return false;
    }
    $base = isset($CONTENIDO_BASE) && is_array($CONTENIDO_BASE) ? $CONTENIDO_BASE : array();
    $overrides = admin_overrides_leer();
    $cambios = array();

    foreach ($contenidoActual as $clave => $valor) {
        if (!is_string($clave) || !is_scalar($valor) || $clave === 'admin_overrides') {
            continue;
        }
        $valor = (string)$valor;
        $valorBase = array_key_exists($clave, $base) ? (string)$base[$clave] : null;
        if ($valorBase !== null && $valor === $valorBase) {
            if (array_key_exists($clave, $overrides)) {
                unset($overrides[$clave]);
                $cambios[$clave] = $valor;
            }
        } elseif ($valorBase === null || $valor !== $valorBase) {
            // No persistir valoresplaceholder sin editar
            if ($valorBase === null && strpos($valor, '{{') === 0) {
                continue;
            }
            if (!array_key_exists($clave, $overrides) || (string)$overrides[$clave] !== $valor) {
                $overrides[$clave] = $valor;
                $cambios[$clave] = $valor;
            }
        }
    }

    if (empty($cambios)) {
        return true;
    }
    return $repository->write('admin_overrides', $overrides);
}
