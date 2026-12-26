<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Calendario Académico';

$mesParam = isset($_GET['mes']) ? trim((string)$_GET['mes']) : '';
$base = DateTime::createFromFormat('Y-m', $mesParam);
if (!$base || $base->format('Y-m') !== $mesParam) {
    $base = new DateTime('first day of this month');
} else {
    $base->modify('first day of this month');
}
$anio = (int)$base->format('Y');
$mes = (int)$base->format('m');
$primerDiaSemana = (int)$base->format('N'); // 1=lunes
$diasMes = (int)$base->format('t');
$mesAnterior = (clone $base)->modify('-1 month')->format('Y-m');
$mesSiguiente = (clone $base)->modify('+1 month')->format('Y-m');

$meses = array(1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre');
$nombreMes = $meses[$mes] . ' ' . $anio;

global $repository, $CONTENIDO;
$eventos = $repository ? $repository->read('eventos') : array();
if (!is_array($eventos)) { $eventos = array(); }
$eventos = array_values(array_filter($eventos, function($ev) {
    return is_array($ev) && (!array_key_exists('activo', $ev) || (bool)$ev['activo']);
}));

function evento_en_fecha($ev, $ymd) {
    $ini = isset($ev['fecha_inicio']) ? trim((string)$ev['fecha_inicio']) : '';
    $fin = isset($ev['fecha_fin']) ? trim((string)$ev['fecha_fin']) : $ini;
    if ($ini === '') { return false; }
    if ($fin === '') { $fin = $ini; }
    return $ymd >= $ini && $ymd <= $fin;
}

$eventosMes = array();
foreach ($eventos as $ev) {
    if (!is_array($ev)) continue;
    $ini = isset($ev['fecha_inicio']) ? trim((string)$ev['fecha_inicio']) : '';
    if ($ini === '') continue;
    $fin = isset($ev['fecha_fin']) ? trim((string)$ev['fecha_fin']) : $ini;
    if ($fin === '') $fin = $ini;
    $mesIni = substr($ini, 0, 7);
    $mesFin = substr($fin, 0, 7);
    $mesActual = $base->format('Y-m');
    if ($mesActual >= $mesIni && $mesActual <= $mesFin) {
        $eventosMes[] = $ev;
    }
}
usort($eventosMes, function($a, $b) {
    return strcmp(isset($a['fecha_inicio']) ? $a['fecha_inicio'] : '', isset($b['fecha_inicio']) ? $b['fecha_inicio'] : '');
});

function clase_categoria($cat) {
    $cat = strtolower(trim((string)$cat));
    if (strpos($cat, 'feriado') !== false || strpos($cat, 'sin clase') !== false) return 'ev-feriado';
    if (strpos($cat, 'examen') !== false) return 'ev-examen';
    if (strpos($cat, 'inscrip') !== false) return 'ev-inscripcion';
    if (strpos($cat, 'habil') !== false || strpos($cat, 'clase') !== false) return 'ev-clase';
    return 'ev-otro';
}
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Accesos directos</p>
        <h1><?php echo h(isset($CONTENIDO['CALENDARIO_TITULO']) && trim((string)$CONTENIDO['CALENDARIO_TITULO']) !== '' ? $CONTENIDO['CALENDARIO_TITULO'] : 'Calendario Académico'); ?></h1>
        <p class="pagina-intro"><?php echo h(isset($CONTENIDO['CALENDARIO_INTRO']) && trim((string)$CONTENIDO['CALENDARIO_INTRO']) !== '' ? $CONTENIDO['CALENDARIO_INTRO'] : 'Consulta los días hábiles de clase, feriados, evaluaciones y actividades del período. La información se actualiza desde el panel docente.'); ?></p>

        <div class="calendario-wrap">
            <div class="calendario-nav">
                <a class="btn-volver" href="calendario-academico.php?mes=<?php echo h($mesAnterior); ?>">← Mes anterior</a>
                <h2 class="calendario-mes"><?php echo h($nombreMes); ?></h2>
                <a class="btn-volver" href="calendario-academico.php?mes=<?php echo h($mesSiguiente); ?>">Mes siguiente →</a>
            </div>

            <div class="calendario-leyenda">
                <span class="leyenda-item"><i class="leyenda-dot ev-clase"></i>Día de clase / hábil</span>
                <span class="leyenda-item"><i class="leyenda-dot ev-feriado"></i>Feriado / sin clases</span>
                <span class="leyenda-item"><i class="leyenda-dot ev-examen"></i>Examen</span>
                <span class="leyenda-item"><i class="leyenda-dot ev-inscripcion"></i>Inscripción / trámite</span>
                <span class="leyenda-item"><i class="leyenda-dot ev-otro"></i>Otro evento</span>
            </div>

            <div class="calendario-grid">
                <div class="cal-dia-nombre">Lun</div>
                <div class="cal-dia-nombre">Mar</div>
                <div class="cal-dia-nombre">Mié</div>
                <div class="cal-dia-nombre">Jue</div>
                <div class="cal-dia-nombre">Vie</div>
                <div class="cal-dia-nombre">Sáb</div>
                <div class="cal-dia-nombre">Dom</div>
                <?php
                for ($i = 1; $i < $primerDiaSemana; $i++) {
                    echo '<div class="cal-celda cal-vacia"></div>';
                }
                for ($dia = 1; $dia <= $diasMes; $dia++) {
                    $ymd = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
                    $marcas = array();
                    foreach ($eventos as $ev) {
                        if (!is_array($ev) || !evento_en_fecha($ev, $ymd)) continue;
                        $cat = isset($ev['categoria']) ? $ev['categoria'] : '';
                        $tit = isset($ev['titulo']) ? $ev['titulo'] : '';
                        $marcas[] = array('clase' => clase_categoria($cat), 'titulo' => $tit, 'categoria' => $cat);
                    }
                    $clases = 'cal-celda';
                    if (!empty($marcas)) { $clases .= ' cal-con-evento'; }
                    $hoy = date('Y-m-d');
                    if ($ymd === $hoy) { $clases .= ' cal-hoy'; }
                    echo '<div class="' . $clases . '">';
                    echo '<span class="cal-num">' . $dia . '</span>';
                    if (!empty($marcas)) {
                        echo '<div class="cal-marcas">';
                        $mostradas = 0;
                        foreach ($marcas as $m) {
                            if ($mostradas >= 3) { echo '<span class="cal-mas">+' . (count($marcas) - 3) . '</span>'; break; }
                            echo '<span class="cal-marca ' . h($m['clase']) . '" title="' . h($m['categoria'] . ': ' . $m['titulo']) . '">' . h($m['titulo']) . '</span>';
                            $mostradas++;
                        }
                        echo '</div>';
                    }
                    echo '</div>';
                }
                ?>
            </div>
        </div>

        <div class="pagina-card" style="margin-top: 28px;">
            <h2>Eventos del mes</h2>
            <?php if (empty($eventosMes)): ?>
                <p>No hay eventos registrados para este mes.</p>
            <?php else: ?>
                <div class="lista-eventos-mes">
                    <?php foreach ($eventosMes as $ev): ?>
                        <?php
                            $cat = isset($ev['categoria']) ? $ev['categoria'] : 'Evento';
                            $ini = isset($ev['fecha_inicio']) ? $ev['fecha_inicio'] : '';
                            $fin = isset($ev['fecha_fin']) ? $ev['fecha_fin'] : '';
                            $fechaTxt = $ini;
                            if ($fin !== '' && $fin !== $ini) { $fechaTxt .= ' al ' . $fin; }
                        ?>
                        <div class="evento-mes-item">
                            <span class="evento-mes-cat <?php echo h(clase_categoria($cat)); ?>"><?php echo h($cat); ?></span>
                            <div>
                                <strong><?php echo h(isset($ev['titulo']) ? $ev['titulo'] : ''); ?></strong>
                                <div class="pagina-meta"><?php echo h($fechaTxt); ?><?php echo !empty($ev['horario']) ? ' · ' . h($ev['horario']) : ''; ?><?php echo !empty($ev['lugar']) ? ' · ' . h($ev['lugar']) : ''; ?></div>
                                <?php if (!empty($ev['descripcion'])): ?><p style="margin:8px 0 0;"><?php echo h($ev['descripcion']); ?></p><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<style>
.calendario-wrap { background:#fff; border:1px solid rgba(10,31,51,0.10); border-radius:16px; padding:24px; box-shadow:0 8px 24px rgba(10,31,51,0.06); }
.calendario-nav { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
.calendario-mes { margin:0; color:var(--azul-profundo); font-size:1.8rem; }
.calendario-leyenda { display:flex; flex-wrap:wrap; gap:14px 18px; margin:0 0 18px; color:#4a5a6a; font-size:0.9rem; }
.leyenda-item { display:inline-flex; align-items:center; gap:8px; }
.leyenda-dot { width:12px; height:12px; border-radius:999px; display:inline-block; background:#7a8fa3; }
.calendario-grid { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:8px; }
.cal-dia-nombre { padding:10px 6px; text-align:center; font-weight:700; color:var(--azul-profundo); background:rgba(61,126,166,0.08); border-radius:8px; font-size:0.9rem; }
.cal-celda { min-height:110px; padding:10px; border:1px solid rgba(10,31,51,0.10); border-radius:10px; background:#fff; }
.cal-vacia { background:#f7f9fb; border-color:transparent; }
.cal-hoy { border-color:var(--azul-claro); box-shadow:inset 0 0 0 1px var(--azul-claro); }
.cal-num { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:999px; font-weight:700; color:var(--azul-profundo); }
.cal-hoy .cal-num { background:var(--azul-profundo); color:#fff; }
.cal-marcas { margin-top:8px; display:flex; flex-direction:column; gap:6px; }
.cal-marca { display:block; padding:4px 6px; border-radius:6px; font-size:0.72rem; line-height:1.3; color:#fff; background:#7a8fa3; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cal-mas { font-size:0.72rem; color:#5a6a7a; font-weight:700; }
.ev-clase { background: #3d7ea6; }
.ev-feriado { background: #a94442; }
.ev-examen { background: #0a1f33; }
.ev-inscripcion { background: #5f8f5b; }
.ev-otro { background: #7a8fa3; }
.leyenda-dot.ev-clase, .leyenda-dot.ev-feriado, .leyenda-dot.ev-examen, .leyenda-dot.ev-inscripcion, .leyenda-dot.ev-otro { background: inherit; }
.leyenda-dot.ev-clase{background:#3d7ea6;} .leyenda-dot.ev-feriado{background:#a94442;} .leyenda-dot.ev-examen{background:#0a1f33;} .leyenda-dot.ev-inscripcion{background:#5f8f5b;} .leyenda-dot.ev-otro{background:#7a8fa3;}
.lista-eventos-mes { display:flex; flex-direction:column; gap:14px; }
.evento-mes-item { display:flex; gap:14px; align-items:flex-start; padding:14px 0; border-bottom:1px solid rgba(10,31,51,0.08); }
.evento-mes-item:last-child { border-bottom:0; padding-bottom:0; }
.evento-mes-cat { display:inline-block; min-width:120px; padding:6px 10px; border-radius:999px; color:#fff; font-size:0.78rem; font-weight:700; text-align:center; }
@media (max-width: 900px) { .calendario-grid { gap:6px; } .cal-celda { min-height:80px; padding:6px; } .cal-marca { font-size:0.66rem; } }
@media (max-width: 700px) { .calendario-nav { justify-content:center; } .calendario-mes { order:-1; width:100%; text-align:center; } .cal-celda { min-height:58px; } .cal-marcas { display:none; } .cal-con-evento .cal-num { background:rgba(61,126,166,0.15); } .evento-mes-item { flex-direction:column; } }
</style>

<?php include 'includes/footer.php'; ?>
