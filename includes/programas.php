<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/storage.php';

global $CARRERAS, $TRIMESTRES, $CONTENIDO;

$precios = Storage::read('precios');
$horarios = Storage::read('horarios');
$eventos = Storage::read('eventos');

$archivoPensum = isset($CONTENIDO['PENSUM_ARCHIVO']) ? $CONTENIDO['PENSUM_ARCHIVO'] : '';
$rutaPensum = dirname(__FILE__) . '/../data/pensum/' . $archivoPensum;
$urlPensum = ($archivoPensum !== '' && file_exists($rutaPensum)) ? ('data/pensum/' . rawurlencode($archivoPensum)) : '';

// Filtro público de horarios (GET)
$filtroPrograma = isset($_GET['programa']) ? $_GET['programa'] : '';
$filtroTrimestre = isset($_GET['trimestre']) ? $_GET['trimestre'] : '';
$filtroTurno = isset($_GET['turno']) ? $_GET['turno'] : '';
?>
<!-- Módulo 9: Ficha de Programas, Precios, Horarios y Almanaque -->
<section id="programas" class="programas-modulo">
    <div class="pestanas">
        <button class="pestana activa" data-tab="catalogo">Ficha de Carrera</button>
        <button class="pestana" data-tab="horarios">Visor de Horarios</button>
        <button class="pestana" data-tab="eventos">Almanaque de Eventos</button>
    </div>

    <!-- Catálogo -->
    <div class="tab-panel active" id="tab-catalogo">
        <h3><?php echo placeholder('TITULO_CATALOGO'); ?></h3>
        <div style="max-width:800px;margin:0 auto 20px;text-align:center;">
            <?php if ($urlPensum !== '') { ?>
                <a href="<?php echo h($urlPensum); ?>" target="_blank" class="btn-guardar" style="display:inline-block;padding:12px 24px;background:var(--azul-profundo);color:#fff;border-radius:10px;text-decoration:none;font-weight:600;">Ver Pensum de Estudio</a>
            <?php } else { ?>
                <span style="display:inline-block;padding:12px 24px;background:#ccc;color:#666;border-radius:10px;font-weight:600;">Pensum no disponible</span>
            <?php } ?>
        </div>
        <div class="ficha-carrera" style="background:#fff;border:1px solid #ddd;border-radius:16px;padding:30px;max-width:800px;margin:0 auto;">
            <p><strong>Título otorgado:</strong> <?php echo placeholder('TITULO_OTORGADO'); ?></p>
            <p><strong>Código oficial:</strong> <?php echo placeholder('CODIGO_OFICIAL'); ?></p>
            <p><strong>Duración:</strong> <?php echo placeholder('DURACION_TRIMESTRES'); ?> trimestres</p>
            <p><strong>Modalidad:</strong> <?php echo placeholder('MODALIDAD'); ?></p>
            <p><strong>Créditos:</strong> <?php echo placeholder('CREDITOS'); ?></p>
            <p><strong>Plan de estudios:</strong> <?php echo placeholder('PLAN_ESTUDIOS'); ?></p>
            <p><strong>Requisitos:</strong> <?php echo placeholder('REQUISITOS'); ?></p>
        </div>
    </div>

    <!-- Precios (solo lectura) -->
    <div class="tab-panel" id="tab-precios">
        <h3>Tabla de Precios Trimestrales</h3>
        <table>
            <thead><tr><th>Programa</th><th>Trimestre</th><th>Matrícula</th><th>Cuota</th><th>Moneda</th><th>Desc.</th><th>Vigencia</th></tr></thead>
            <tbody>
            <?php
            if (is_array($precios) && count($precios) > 0) {
                foreach ($precios as $p) {
                    echo '<tr>';
                    echo '<td>' . h(isset($p['programa']) ? $p['programa'] : '') . '</td>';
                    echo '<td>' . h(isset($p['trimestre']) ? $p['trimestre'] : '') . '</td>';
                    echo '<td>' . h(isset($p['matricula']) ? $p['matricula'] : '') . '</td>';
                    echo '<td>' . h(isset($p['cuota']) ? $p['cuota'] : '') . '</td>';
                    echo '<td>' . h(isset($p['moneda']) ? $p['moneda'] : '') . '</td>';
                    echo '<td>' . h(isset($p['descuento']) ? $p['descuento'] : '') . '</td>';
                    echo '<td>' . h(isset($p['vigencia']) ? $p['vigencia'] : '') . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="7">Sin precios registrados.</td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- Horarios (lectura + filtro público) -->
    <div class="tab-panel" id="tab-horarios">
        <h3>Visor de Horarios</h3>
        <form class="filtro-horario" method="get" action="index.php#programas">
            <input type="hidden" name="tab" value="horarios">
            <select name="programa">
                <option value="">-- Carrera --</option>
                <?php
                if (is_array($CARRERAS)) {
                    foreach ($CARRERAS as $c) {
                        echo '<option value="' . h($c) . '">' . h($c) . '</option>';
                    }
                }
                ?>
            </select>
            <select name="trimestre">
                <option value="">-- Trimestre --</option>
                <?php
                if (is_array($TRIMESTRES)) {
                    foreach ($TRIMESTRES as $t) {
                        echo '<option value="' . h($t) . '">' . h($t) . '</option>';
                    }
                }
                ?>
            </select>
            <select name="turno">
                <option value="">-- Turno --</option>
                <option>Mañana</option>
                <option>Tarde</option>
                <option>Noche</option>
                <option>Sábado</option>
            </select>
            <button type="submit">Filtrar</button>
        </form>
        <table>
            <thead><tr><th>Programa</th><th>Trimestre</th><th>Asignatura</th><th>Días</th><th>Horario</th><th>Aula</th><th>Profesor</th></tr></thead>
            <tbody>
            <?php
            if (is_array($horarios) && count($horarios) > 0) {
                $mostrarAlgo = false;
                foreach ($horarios as $h) {
                    $prog = isset($h['programa']) ? $h['programa'] : '';
                    $trim = isset($h['trimestre']) ? $h['trimestre'] : '';
                    $hora = isset($h['hora_inicio']) ? $h['hora_inicio'] : '';
                    // Filtro por programa y trimestre
                    if ($filtroPrograma !== '' && $prog !== $filtroPrograma) {
                        continue;
                    }
                    if ($filtroTrimestre !== '' && $trim !== $filtroTrimestre) {
                        continue;
                    }
                    // Filtro por turno (inferido de la hora de inicio)
                    if ($filtroTurno !== '') {
                        $horaMatch = false;
                        if ($filtroTurno === 'Mañana' && $hora >= '06:00' && $hora < '12:00') { $horaMatch = true; }
                        if ($filtroTurno === 'Tarde' && $hora >= '12:00' && $hora < '18:00') { $horaMatch = true; }
                        if ($filtroTurno === 'Noche' && $hora >= '18:00' && $hora < '23:00') { $horaMatch = true; }
                        if ($filtroTurno === 'Sábado') { 
                            $diasH = isset($h['dias']) ? $h['dias'] : '';
                            $horaMatch = (strpos($diasH, 'Sábado') !== false); 
                        }
                        if (!$horaMatch) {
                            continue;
                        }
                    }
                    echo '<tr>';
                    echo '<td>' . h($prog) . '</td>';
                    echo '<td>' . h($trim) . '</td>';
                    echo '<td>' . h(isset($h['asignatura']) ? $h['asignatura'] : '') . '</td>';
                    echo '<td>' . h(isset($h['dias']) ? $h['dias'] : '') . '</td>';
                    echo '<td>' . h($hora) . ' - ' . h(isset($h['hora_fin']) ? $h['hora_fin'] : '') . '</td>';
                    echo '<td>' . h(isset($h['aula']) ? $h['aula'] : '') . '</td>';
                    echo '<td>' . h(isset($h['profesor']) ? $h['profesor'] : '') . '</td>';
                    echo '</tr>';
                    $mostrarAlgo = true;
                }
                if (!$mostrarAlgo) {
                    echo '<tr><td colspan="7">Sin horarios que coincidan con el filtro.</td></tr>';
                }
            } else {
                echo '<tr><td colspan="7">Sin horarios registrados.</td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- Almanaque de Eventos - vista calendario gráfica -->
    <div class="tab-panel" id="tab-eventos">
        <h3>Almanaque de Eventos - Calendario</h3>
        <div style="background:#fff;border:1px solid #ddd;border-radius:16px;padding:20px;max-width:900px;margin:20px auto;">
            <p><strong>Eventos registrados:</strong> <?php echo count($eventos); ?> eventos</p>
            <div style="background:#f4f6f8;border-radius:12;padding:15px;margin:10px 0;">
                <?php
                if (is_array($eventos) && count($eventos) > 0) {
                    foreach ($eventos as $e) {
                        $titulo = isset($e['titulo']) ? $e['titulo'] : '';
                        $fecha_inicio = isset($e['fecha_inicio']) ? $e['fecha_inicio'] : '';
                        $fecha_fin = isset($e['fecha_fin']) ? $e['fecha_fin'] : '';
                        $lugar = isset($e['lugar']) ? $e['lugar'] : '';
                        echo '<div style="border-left: 4px solid var(--azul-claro); padding: 12px 16px; margin: 10px 0; background:#f8fafc;border-radius:8px;';
                        if ($fecha_inicio) {
                            echo ' border-left-color: var(--azul-claro);';
                        }
                        echo '"><strong>' . h($titulo) . '</strong>';
                        if ($fecha_inicio) {
                            echo ' - ' . h($fecha_inicio);
                            if ($fecha_fin !== $fecha_inicio) echo ' al ' . h($fecha_fin);
                        }
                        if ($lugar) echo ' en ' . h($lugar);
                        echo '</div>';
                    }
                } else {
                    echo '<p>Sin eventos registrados.</p>';
                }
                ?>
            </div>
        </div>
    </div>
</section>

<script>
/* Pestañas: funcionamiento original (Vanilla ES5) */
(function() {
    function obtener(clase) {
        if (document.getElementsByClassName) {
            return document.getElementsByClassName(clase);
        }
        var res = [], nodos = document.getElementsByTagName('*');
        for (var i = 0; i < nodos.length; i++) {
            if (nodos[i].nodeType === 1 && (' ' + nodos[i].className + ' ').indexOf(' ' + clase + ' ') > -1) {
                res.push(nodos[i]);
            }
        }
        return res;
    }

    function activar(tab) {
        var paneles = obtener('tab-panel');
        var i;
        for (i = 0; i < paneles.length; i++) {
            paneles[i].style.display = 'none';
        }
        var botones = obtener('pestana');
        for (i = 0; i < botones.length; i++) {
            botones[i].className = 'pestana';
        }
        var panel = document.getElementById('tab-' + tab);
        if (panel) {
            panel.style.display = 'block';
        }
        for (i = 0; i < botones.length; i++) {
            if (botones[i].getAttribute && botones[i].getAttribute('data-tab') === tab) {
                botones[i].className = 'pestana activa';
            }
        }
    }

    var pestanas = obtener('pestana');
    for (var k = 0; k < pestanas.length; k++) {
        (function(boton) {
            if (boton.addEventListener) {
                boton.addEventListener('click', function() {
                    activar(boton.getAttribute('data-tab'));
                }, false);
            } else if (boton.attachEvent) {
                boton.attachEvent('onclick', function() {
                    activar(boton.getAttribute('data-tab'));
                });
            }
        })(pestanas[k]);
    }

    var qs = location.search || '';
    var mTab = qs.match(/[?&]tab=([^&]*)/);
    if (mTab) {
        activar(mTab[1]);
    }
})();
</script>