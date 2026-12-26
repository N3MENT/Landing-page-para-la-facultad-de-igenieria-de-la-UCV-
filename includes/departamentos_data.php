<?php
/**
 * Datos de los Departamentos Académicos (Plantilla 3).
 *
 * El contenido detallado se guarda en la clave `departamentos_contenido` del
 * repositorio (config_textos en Supabase, JSON en desarrollo), siguiendo el
 * mismo patrón que los servicios académicos. Si aún no hay contenido guardado,
 * se usan los textos base de la vista general y marcadores de posición para
 * las secciones que el panel docente debe completar.
 */

if (!function_exists('departamentos_base_defecto')) {
    function departamentos_base_defecto() {
        return array(
            'automatica' => array(
                'slug'              => 'automatica',
                'nombre'            => 'Automática',
                'nombre_oficial'    => 'Departamento de Automática',
                'enfoque'           => 'Control, instrumentación, robótica y mecatrónica.',
                'descripcion_corta' => 'Control, instrumentación, robótica y mecatrónica.',
                'banner'            => '',
                'descripcion'       => '',
                'jefe'              => '',
                'correo'            => '',
                'ubicacion_horario' => '',
                'asignaturas'       => array(),
                'laboratorios'      => array(),
                'planta'            => array(),
            ),
            'diseno' => array(
                'slug'              => 'diseno',
                'nombre'            => 'Diseño',
                'nombre_oficial'    => 'Departamento de Diseño',
                'enfoque'           => 'Mecánica de sólidos, diseño de máquinas y CAD/CAE.',
                'descripcion_corta' => 'Mecánica de sólidos, diseño de máquinas y CAD/CAE.',
                'banner'            => '',
                'descripcion'       => '',
                'jefe'              => '',
                'correo'            => '',
                'ubicacion_horario' => '',
                'asignaturas'       => array(),
                'laboratorios'      => array(),
                'planta'            => array(),
            ),
            'energetica' => array(
                'slug'              => 'energetica',
                'nombre'            => 'Energética',
                'nombre_oficial'    => 'Departamento de Energética',
                'enfoque'           => 'Termodinámica, fluidos, transferencia de calor y máquinas térmicas/hidráulicas.',
                'descripcion_corta' => 'Termodinámica, fluidos, transferencia de calor y máquinas térmicas/hidráulicas.',
                'banner'            => '',
                'descripcion'       => '',
                'jefe'              => '',
                'correo'            => '',
                'ubicacion_horario' => '',
                'asignaturas'       => array(),
                'laboratorios'      => array(),
                'planta'            => array(),
            ),
            'tecnologia-de-produccion' => array(
                'slug'              => 'tecnologia-de-produccion',
                'nombre'            => 'Tecnología de Producción',
                'nombre_oficial'    => 'Departamento de Tecnología de Producción',
                'enfoque'           => 'Materiales, manufactura, metalurgia y mantenimiento.',
                'descripcion_corta' => 'Materiales, manufactura, metalurgia y mantenimiento.',
                'banner'            => '',
                'descripcion'       => '',
                'jefe'              => '',
                'correo'            => '',
                'ubicacion_horario' => '',
                'asignaturas'       => array(),
                'laboratorios'      => array(),
                'planta'            => array(),
            ),
        );
    }
}

if (!function_exists('departamento_escalafones')) {
    function departamento_escalafones() {
        return array('Titular', 'Asociado', 'Agregado', 'Asistente', 'Instructor');
    }
}

if (!function_exists('departamento_tipos_asignatura')) {
    function departamento_tipos_asignatura() {
        return array('Obligatoria', 'Electiva');
    }
}

if (!function_exists('departamento_campos_lista')) {
    function departamento_campos_lista($campo) {
        $mapa = array(
            'asignaturas' => array('codigo', 'nombre', 'semestre', 'uc', 'tipo', 'programa_pdf'),
            'laboratorios' => array('nombre', 'ubicacion', 'actividades', 'encargado'),
            'planta' => array('nombre', 'escalafon', 'catedra', 'correo'),
        );
        return isset($mapa[$campo]) ? $mapa[$campo] : array();
    }
}

if (!function_exists('departamento_normalizar')) {
    function departamento_normalizar($dep, $slug) {
        $base = departamentos_base_defecto();
        $plantilla = isset($base[$slug]) ? $base[$slug] : array(
            'slug' => $slug,
            'nombre' => $slug,
            'nombre_oficial' => 'Departamento de ' . $slug,
            'enfoque' => '',
            'descripcion_corta' => '',
            'banner' => '',
            'descripcion' => '',
            'jefe' => '',
            'correo' => '',
            'ubicacion_horario' => '',
            'asignaturas' => array(),
            'laboratorios' => array(),
            'planta' => array(),
        );
        if (!is_array($dep)) { $dep = array(); }
        $campos = array('nombre', 'nombre_oficial', 'enfoque', 'descripcion_corta', 'banner', 'descripcion', 'jefe', 'correo', 'ubicacion_horario');
        foreach ($campos as $campo) {
            $plantilla[$campo] = isset($dep[$campo]) && is_scalar($dep[$campo]) ? trim((string)$dep[$campo]) : $plantilla[$campo];
        }
        $plantilla['slug'] = $slug;
        if ($plantilla['nombre'] === '') { $plantilla['nombre'] = $slug; }
        if ($plantilla['nombre_oficial'] === '') { $plantilla['nombre_oficial'] = 'Departamento de ' . $plantilla['nombre']; }
        if ($plantilla['descripcion_corta'] === '') { $plantilla['descripcion_corta'] = $plantilla['enfoque']; }
        if ($plantilla['enfoque'] === '') { $plantilla['enfoque'] = $plantilla['descripcion_corta']; }

        foreach (array('asignaturas', 'laboratorios', 'planta') as $lista) {
            $plantilla[$lista] = array();
            if (!isset($dep[$lista]) || !is_array($dep[$lista])) { continue; }
            $keys = departamento_campos_lista($lista);
            foreach ($dep[$lista] as $fila) {
                if (!is_array($fila)) { continue; }
                $norm = array();
                foreach ($keys as $k) {
                    $norm[$k] = isset($fila[$k]) && is_scalar($fila[$k]) ? trim((string)$fila[$k]) : '';
                }
                $plantilla[$lista][] = $norm;
            }
        }
        return $plantilla;
    }
}

if (!function_exists('departamentos_cargar')) {
    function departamentos_cargar($repository = null) {
        if ($repository === null) {
            global $repository;
        }
        $base = departamentos_base_defecto();

        // Departamentos registrados en la tabla normalizada (public.departamentos)
        $modulos = class_exists('ModulosMap') ? ModulosMap::lista('departamentos') : array();
        if (is_array($modulos)) {
            foreach ($modulos as $m) {
                if (!is_array($m)) { continue; }
                $nombre = isset($m['nombre']) ? trim((string)$m['nombre']) : '';
                if ($nombre === '' || strpos($nombre, '{{') !== false) { continue; }
                if (isset($m['activo']) && (string)$m['activo'] === '0') { continue; }
                $slug = slug_texto($nombre);
                if ($slug === '') { continue; }
                if (!isset($base[$slug])) {
                    $desc = isset($m['descripcion']) ? trim((string)$m['descripcion']) : '';
                    $base[$slug] = departamento_normalizar(array(
                        'nombre' => $nombre,
                        'nombre_oficial' => (stripos($nombre, 'departamento') === 0) ? $nombre : ('Departamento de ' . $nombre),
                        'enfoque' => $desc,
                        'descripcion_corta' => $desc,
                    ), $slug);
                }
                $imagen = isset($m['imagen']) ? trim((string)$m['imagen']) : '';
                if ($imagen !== '' && strpos($imagen, '{{') === false && $base[$slug]['banner'] === '') {
                    $base[$slug]['banner'] = $imagen;
                }
            }
        }

        // Contenido detallado guardado desde el panel docente
        $guardado = ($repository && method_exists($repository, 'read')) ? $repository->read('departamentos_contenido') : array();
        if (is_array($guardado)) {
            foreach ($guardado as $item) {
                if (!is_array($item)) { continue; }
                $slug = isset($item['slug']) ? slug_texto($item['slug']) : '';
                if ($slug === '') { continue; }
                $actual = isset($base[$slug]) ? $base[$slug] : array();
                $base[$slug] = departamento_normalizar(array_merge($actual, $item), $slug);
            }
        }

        return array_values($base);
    }
}

if (!function_exists('departamentos_guardar')) {
    function departamentos_guardar($repository, $lista) {
        return $repository->write('departamentos_contenido', array_values($lista));
    }
}

if (!function_exists('departamento_buscar')) {
    function departamento_buscar($lista, $slug) {
        $slug = slug_texto($slug);
        if ($slug === '' || !is_array($lista)) { return null; }
        foreach ($lista as $dep) {
            if (!is_array($dep)) { continue; }
            $candidatos = array(
                isset($dep['slug']) ? slug_texto($dep['slug']) : '',
                isset($dep['nombre']) ? slug_texto($dep['nombre']) : '',
                isset($dep['nombre_oficial']) ? slug_texto(preg_replace('/^departamento\s+de\s+/i', '', $dep['nombre_oficial'])) : '',
                isset($dep['nombre_oficial']) ? slug_texto($dep['nombre_oficial']) : '',
            );
            if (in_array($slug, $candidatos, true)) { return $dep; }
        }
        return null;
    }
}

if (!function_exists('departamento_url_archivo')) {
    /** URL usable de un archivo subido (Storage remoto o data/ local). */
    function departamento_url_archivo($valor, $subdir = '') {
        $valor = trim((string)$valor);
        if ($valor === '' || strpos($valor, '{{') !== false) { return ''; }
        $url = archivo_url($valor, $subdir);
        if ($url !== '') { return $url; }
        if (preg_match('#^(https?:)?//#i', $valor)) { return $valor; }
        return '';
    }
}

if (!function_exists('departamento_texto')) {
    /** Muestra texto o el marcador de posición de la plantilla. */
    function departamento_texto($valor, $placeholder) {
        $valor = trim((string)$valor);
        if ($valor === '' || strpos($valor, '{{') !== false) {
            return '<span class="dep-pendiente">' . h($placeholder) . '</span>';
        }
        return h($valor);
    }
}

if (!function_exists('departamento_valor_o_marcador')) {
    function departamento_valor_o_marcador($valor, $placeholder) {
        $valor = trim((string)$valor);
        if ($valor === '' || strpos($valor, '{{') !== false) { return $placeholder; }
        return $valor;
    }
}

if (!function_exists('departamento_nombre_jefe')) {
    function departamento_nombre_jefe($valor) {
        $valor = departamento_valor_o_marcador($valor, 'Prof. [Nombre y Apellido]');
        if (stripos($valor, 'prof.') !== 0 && stripos($valor, 'profesor') !== 0 && strpos($valor, '[') === false) {
            return 'Prof. ' . $valor;
        }
        return $valor;
    }
}
