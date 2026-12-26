<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';
require_once 'includes/departamentos_data.php';

$paginaBaseHref = (defined('BASE_URL') && BASE_URL !== '') ? rtrim(BASE_URL, '/') . '/' : '/';
$slug = isset($_GET['dep']) ? slug_texto($_GET['dep']) : '';
$departamentos = departamentos_cargar($repository);
$dep = departamento_buscar($departamentos, $slug);

if ($dep === null) {
    http_response_code(404);
    $tituloPagina = 'Departamento no encontrado';
} else {
    $tituloPagina = $dep['nombre_oficial'];
}
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow"><a href="departamentos.php">Departamentos Académicos</a> / Detalle</p>

        <?php if ($dep === null): ?>
            <h1>Departamento no encontrado</h1>
            <p class="pagina-intro">El departamento solicitado no está registrado o fue movido.</p>
            <p><a class="btn-volver" href="departamentos.php">← Ver todos los departamentos</a></p>
        <?php else: ?>
            <?php
                $banner = departamento_url_archivo($dep['banner'], 'departamentos');
                $correo = trim($dep['correo']);
                $correoEsValido = ($correo !== '' && strpos($correo, '{{') === false && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false);
                $escalafones = departamento_escalafones();
            ?>

            <header class="dep-cabecera">
                <h1><?php echo h($dep['nombre_oficial']); ?></h1>
                <p class="dep-enfoque"><?php echo departamento_texto($dep['enfoque'], '[Frase descriptiva del área de especialización]'); ?></p>
                <?php if ($banner !== ''): ?>
                    <div class="dep-banner">
                        <img src="<?php echo h($banner); ?>" alt="Laboratorio principal del <?php echo h($dep['nombre_oficial']); ?>" width="1920" height="600" loading="lazy">
                    </div>
                <?php else: ?>
                    <div class="dep-banner dep-banner-vacio" role="img" aria-label="Espacio para fotografía horizontal del laboratorio principal">
                        [Fotografía horizontal (1920x600px) del laboratorio principal del departamento]
                    </div>
                <?php endif; ?>

                <nav class="dep-nav" aria-label="Secciones del departamento">
                    <a href="departamentos/<?php echo rawurlencode($slug); ?>#informacion-general">Información General y Jefatura</a>
                    <a href="departamentos/<?php echo rawurlencode($slug); ?>#asignaturas">Asignaturas Adscritas</a>
                    <a href="departamentos/<?php echo rawurlencode($slug); ?>#laboratorios">Laboratorios y Talleres</a>
                    <a href="departamentos/<?php echo rawurlencode($slug); ?>#planta-profesoral">Planta Profesoral</a>
                </nav>
            </header>

            <section class="dep-seccion" id="informacion-general">
                <h2>Información General y Jefatura</h2>
                <div class="dep-info-grid">
                    <div class="pagina-card dep-descripcion-card">
                        <h3>Descripción del Área</h3>
                        <p class="dep-descripcion"><?php echo departamento_texto($dep['descripcion'], '[Descripción del área (3 a 5 líneas)]'); ?></p>
                    </div>
                    <div class="pagina-card dep-jefatura-card">
                        <h3>Jefatura del Departamento</h3>
                        <dl class="dep-datos">
                            <div>
                                <dt>Jefe(a)</dt>
                                <dd><?php echo h(departamento_nombre_jefe($dep['jefe'])); ?></dd>
                            </div>
                            <div>
                                <dt>Correo Institucional</dt>
                                <dd><?php if ($correoEsValido): ?><a href="mailto:<?php echo h($correo); ?>"><?php echo h($correo); ?></a><?php else: ?><?php echo departamento_texto($dep['correo'], '[correo.departamento@ucv.ve]'); ?><?php endif; ?></dd>
                            </div>
                            <div>
                                <dt>Ubicación y Horario</dt>
                                <dd><?php echo departamento_texto($dep['ubicacion_horario'], '[Edificio, Piso, Oficina] | [Horario de atención]'); ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            <section class="dep-seccion" id="asignaturas">
                <h2>Asignaturas Adscritas</h2>
                <p class="dep-seccion-nota">Consulta el programa sinóptico de cada asignatura del departamento.</p>
                <div class="dep-filtros">
                    <div class="dep-buscar-wrap">
                        <label for="depBuscarAsig" class="sr-only">Buscar asignatura por nombre o código</label>
                        <input type="search" id="depBuscarAsig" placeholder="Buscar por nombre o código..." autocomplete="off">
                    </div>
                    <div>
                        <label for="depFiltroTipo" class="sr-only">Filtrar por tipo</label>
                        <select id="depFiltroTipo">
                            <option value="">Todos los tipos</option>
                            <option value="Obligatoria">Obligatoria</option>
                            <option value="Electiva">Electiva</option>
                        </select>
                    </div>
                    <span class="dep-contador" id="depContadorAsig"></span>
                </div>

                <div class="dep-tabla-wrap">
                    <table class="dep-tabla" id="depTablaAsignaturas">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre de la Asignatura</th>
                                <th>Semestre</th>
                                <th>U.C.</th>
                                <th>Tipo</th>
                                <th>Programa Sinóptico</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dep['asignaturas'])): ?>
                                <tr class="dep-fila-placeholder">
                                    <td>[Código]</td>
                                    <td>[Nombre de la Asignatura]</td>
                                    <td>[Semestre]</td>
                                    <td>[U.C.]</td>
                                    <td>[Obligatoria / Electiva]</td>
                                    <td><span class="dep-btn-pdf dep-btn-pdf-off">[Descargar PDF]</span></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dep['asignaturas'] as $asig): ?>
                                    <?php
                                        $pdf = departamento_url_archivo(isset($asig['programa_pdf']) ? $asig['programa_pdf'] : '', 'documentos');
                                        $tipo = isset($asig['tipo']) ? trim((string)$asig['tipo']) : '';
                                        $buscar = trim((isset($asig['codigo']) ? $asig['codigo'] : '') . ' ' . (isset($asig['nombre']) ? $asig['nombre'] : ''));
                                    ?>
                                    <tr data-buscar="<?php echo h($buscar); ?>" data-tipo="<?php echo h($tipo); ?>">
                                        <td class="dep-codigo"><?php echo h(isset($asig['codigo']) ? $asig['codigo'] : ''); ?></td>
                                        <td><?php echo h(isset($asig['nombre']) ? $asig['nombre'] : ''); ?></td>
                                        <td><?php echo h(isset($asig['semestre']) ? $asig['semestre'] : ''); ?></td>
                                        <td><?php echo h(isset($asig['uc']) ? $asig['uc'] : ''); ?></td>
                                        <td><span class="dep-tipo <?php echo stripos($tipo, 'Electiva') !== false ? 'dep-tipo-electiva' : 'dep-tipo-obligatoria'; ?>"><?php echo h($tipo !== '' ? $tipo : '—'); ?></span></td>
                                        <td>
                                            <?php if ($pdf !== ''): ?>
                                                <a class="dep-btn-pdf" href="<?php echo h($pdf); ?>" target="_blank" rel="noopener noreferrer">[Descargar PDF]</a>
                                            <?php else: ?>
                                                <span class="dep-no-pdf">No publicado</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="dep-filtro-vacio" id="depFiltroVacio" hidden>No se encontraron asignaturas con los criterios seleccionados.</p>
            </section>

            <section class="dep-seccion" id="laboratorios">
                <h2>Laboratorios y Talleres Asociados</h2>
                <div class="dep-lab-grid">
                    <?php if (empty($dep['laboratorios'])): ?>
                        <article class="pagina-card dep-lab-card dep-pendiente-card">
                            <h3>[Nombre del Laboratorio]</h3>
                            <p><strong>Ubicación:</strong> [Ubicación]</p>
                            <p><strong>Actividades y Equipamiento:</strong> [Actividades y Equipamiento]</p>
                            <p class="dep-lab-encargado"><strong>Encargado:</strong> Prof. [Nombre y Apellido]</p>
                        </article>
                    <?php else: ?>
                        <?php foreach ($dep['laboratorios'] as $lab): ?>
                            <article class="pagina-card dep-lab-card">
                                <h3><?php echo h(isset($lab['nombre']) ? $lab['nombre'] : 'Laboratorio'); ?></h3>
                                <p><strong>Ubicación:</strong> <?php echo departamento_texto(isset($lab['ubicacion']) ? $lab['ubicacion'] : '', '[Ubicación]'); ?></p>
                                <p><strong>Actividades y Equipamiento:</strong> <?php echo departamento_texto(isset($lab['actividades']) ? $lab['actividades'] : '', '[Actividades y Equipamiento]'); ?></p>
                                <p class="dep-lab-encargado"><strong>Encargado:</strong> <?php echo h(departamento_nombre_jefe(isset($lab['encargado']) ? $lab['encargado'] : '')); ?></p>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="dep-seccion" id="planta-profesoral">
                <h2>Planta Profesoral</h2>
                <div class="dep-tabla-wrap">
                    <table class="dep-tabla">
                        <thead>
                            <tr>
                                <th>Nombre del Docente</th>
                                <th>Escalafón</th>
                                <th>Cátedra / Asignaturas</th>
                                <th>Correo Electrónico</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dep['planta'])): ?>
                                <tr class="dep-fila-placeholder">
                                    <td>[Nombre del Docente]</td>
                                    <td>[Titular / Asociado / Agregado / Asistente / Instructor]</td>
                                    <td>[Cátedra / Asignaturas]</td>
                                    <td>[correo@ucv.ve]</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dep['planta'] as $prof): ?>
                                    <?php
                                        $email = isset($prof['correo']) ? trim((string)$prof['correo']) : '';
                                        $emailValido = ($email !== '' && strpos($email, '{{') === false && filter_var($email, FILTER_VALIDATE_EMAIL) !== false);
                                        $escalafon = isset($prof['escalafon']) ? trim((string)$prof['escalafon']) : '';
                                    ?>
                                    <tr>
                                        <td><strong><?php echo h(isset($prof['nombre']) ? $prof['nombre'] : ''); ?></strong></td>
                                        <td><span class="dep-escalafon <?php echo in_array($escalafon, $escalafones, true) ? 'dep-escalafon-oficial' : ''; ?>"><?php echo h($escalafon !== '' ? $escalafon : '—'); ?></span></td>
                                        <td><?php echo h(isset($prof['catedra']) ? $prof['catedra'] : ''); ?></td>
                                        <td><?php if ($emailValido): ?><a href="mailto:<?php echo h($email); ?>"><?php echo h($email); ?></a><?php else: ?><?php echo departamento_texto($email, '[correo@ucv.ve]'); ?><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <p style="margin-top: 32px; display:flex; gap:14px; flex-wrap:wrap;">
                <a class="btn-volver" href="departamentos.php">← Todos los departamentos</a>
                <a class="btn-volver" href="index.php">Volver al inicio</a>
            </p>
        <?php endif; ?>
    </div>
</section>

<style>
.dep-cabecera h1 { margin-bottom: 8px; }
.dep-enfoque { font-size: 1.12rem; color: #4a5a6a; margin: 0 0 24px; }
.dep-banner { width: 100%; aspect-ratio: 1920 / 600; background: var(--azul-profundo); border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(10,31,51,0.10); }
.dep-banner img { width: 100%; height: 100%; object-fit: cover; display: block; }
.dep-banner-vacio { display: flex; align-items: center; justify-content: center; padding: 24px; text-align: center; color: #c8d6e2; font-size: 0.95rem; border: 1px dashed rgba(255,255,255,0.25); background: linear-gradient(135deg, var(--azul-profundo), var(--azul-claro)); }
.dep-nav { display: flex; flex-wrap: wrap; gap: 10px; margin: 22px 0 10px; }
.dep-nav a { display: inline-block; padding: 9px 15px; border-radius: 999px; background: #fff; border: 1px solid rgba(10,31,51,0.12); color: var(--azul-profundo); font-size: 0.9rem; font-weight: 700; text-decoration: none; }
.dep-nav a:hover { background: var(--azul-claro); border-color: var(--azul-claro); color: #fff; }
.dep-seccion { margin-top: 44px; scroll-margin-top: 24px; }
.dep-seccion h2 { border-bottom: 2px solid rgba(61,126,166,0.25); padding-bottom: 10px; margin-bottom: 20px; }
.dep-seccion-nota { margin: -10px 0 18px; font-size: 0.95rem; }
.dep-info-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 22px; align-items: start; }
.dep-descripcion { white-space: pre-line; margin: 0; }
.dep-datos { margin: 0; display: flex; flex-direction: column; gap: 16px; }
.dep-datos dt { font-size: 0.82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--azul-claro); margin-bottom: 4px; }
.dep-datos dd { margin: 0; color: var(--azul-profundo); font-weight: 600; line-height: 1.6; }
.dep-filtros { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 16px; }
.dep-buscar-wrap { flex: 1 1 260px; }
.dep-filtros input, .dep-filtros select { width: 100%; padding: 11px 14px; border: 1px solid rgba(10,31,51,0.18); border-radius: 10px; background: #fff; color: var(--azul-profundo); font-size: 0.95rem; }
.dep-filtros select { width: auto; min-width: 190px; }
.dep-filtros input:focus, .dep-filtros select:focus { outline: none; border-color: var(--azul-claro); box-shadow: 0 0 0 3px rgba(61,126,166,0.15); }
.dep-contador { color: #5a6a7a; font-size: 0.9rem; font-weight: 700; }
.dep-tabla-wrap { overflow-x: auto; background: #fff; border: 1px solid rgba(10,31,51,0.10); border-radius: 14px; box-shadow: 0 8px 24px rgba(10,31,51,0.05); }
.dep-tabla { width: 100%; border-collapse: collapse; min-width: 720px; }
.dep-tabla th { background: var(--azul-profundo); color: #fff; text-align: left; padding: 14px 16px; font-size: 0.9rem; font-weight: 700; white-space: nowrap; }
.dep-tabla td { padding: 14px 16px; border-bottom: 1px solid rgba(10,31,51,0.08); color: #34495e; font-size: 0.94rem; vertical-align: middle; }
.dep-tabla tbody tr:last-child td { border-bottom: 0; }
.dep-tabla tbody tr:hover td { background: rgba(61,126,166,0.04); }
.dep-codigo { font-weight: 700; color: var(--azul-profundo) !important; white-space: nowrap; }
.dep-tipo { display: inline-block; padding: 5px 11px; border-radius: 999px; font-size: 0.8rem; font-weight: 700; white-space: nowrap; }
.dep-tipo-obligatoria { background: rgba(61,126,166,0.14); color: var(--azul-profundo); }
.dep-tipo-electiva { background: rgba(95,143,91,0.16); color: #3f6b3c; }
.dep-btn-pdf { display: inline-block; padding: 8px 13px; border-radius: 8px; background: var(--azul-profundo); color: #fff !important; font-size: 0.85rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.dep-btn-pdf:hover { background: var(--azul-claro); color: #fff !important; }
.dep-btn-pdf-off, .dep-no-pdf { display: inline-block; padding: 8px 12px; border-radius: 8px; background: rgba(10,31,51,0.06); color: #7a8fa3 !important; font-size: 0.85rem; font-weight: 700; white-space: nowrap; }
.dep-filtro-vacio { margin-top: 12px; font-style: italic; }
.dep-lab-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
.dep-lab-card p { margin: 0 0 10px; font-size: 0.95rem; }
.dep-lab-card p strong { color: var(--azul-profundo); }
.dep-lab-encargado { margin-top: 14px !important; padding-top: 12px; border-top: 1px solid rgba(10,31,51,0.08); }
.dep-escalafon { display: inline-block; padding: 5px 10px; border-radius: 999px; font-size: 0.82rem; font-weight: 700; }
.dep-escalafon-oficial { background: rgba(61,126,166,0.14); color: var(--azul-profundo); }
.dep-pendiente { color: #7a8fa3; font-style: italic; }
.dep-fila-placeholder td, .dep-pendiente-card { color: #7a8fa3; font-style: italic; }
.dep-fila-placeholder td strong, .dep-pendiente-card strong { font-style: normal; }
@media (max-width: 820px) {
    .dep-info-grid, .dep-lab-grid { grid-template-columns: 1fr; }
    .dep-banner { aspect-ratio: 16 / 6; }
}
</style>

<script>
(function () {
    var input = document.getElementById('depBuscarAsig');
    var tipo = document.getElementById('depFiltroTipo');
    var tabla = document.getElementById('depTablaAsignaturas');
    var vacio = document.getElementById('depFiltroVacio');
    var contador = document.getElementById('depContadorAsig');
    if (!input || !tipo || !tabla) { return; }
    var filas = tabla.querySelectorAll('tbody tr');
    function normalizar(s) {
        return (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    }
    function aplicar() {
        var q = normalizar(input.value.trim());
        var t = tipo.value;
        var visibles = 0;
        var total = 0;
        for (var i = 0; i < filas.length; i++) {
            var f = filas[i];
            if (f.className.indexOf('dep-fila-placeholder') !== -1) { continue; }
            total++;
            var coincideQ = q === '' || normalizar(f.getAttribute('data-buscar')).indexOf(q) !== -1;
            var coincideT = t === '' || normalizar(f.getAttribute('data-tipo')) === normalizar(t);
            f.style.display = (coincideQ && coincideT) ? '' : 'none';
            if (coincideQ && coincideT) { visibles++; }
        }
        contador.textContent = total > 0 ? (visibles + ' de ' + total + ' asignaturas') : '';
        if (vacio) { vacio.hidden = !(total > 0 && visibles === 0); }
    }
    input.addEventListener('input', aplicar);
    tipo.addEventListener('change', aplicar);
    aplicar();
})();
</script>

<?php include 'includes/footer.php'; ?>
