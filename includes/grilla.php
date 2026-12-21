<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<?php
$accesos = array(
    array(
        'titulo' => 'Calendario Académico',
        'url'    => isset($CONTENIDO['ACCESO_CALENDARIO_URL']) && $CONTENIDO['ACCESO_CALENDARIO_URL'] !== '' && strpos($CONTENIDO['ACCESO_CALENDARIO_URL'], '{{') === false ? $CONTENIDO['ACCESO_CALENDARIO_URL'] : 'index.php?tab=eventos#programas',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'externo' => false,
    ),
    array(
        'titulo' => 'Programación Docente',
        'url'    => isset($CONTENIDO['ACCESO_PROGRAMACION_URL']) && $CONTENIDO['ACCESO_PROGRAMACION_URL'] !== '' && strpos($CONTENIDO['ACCESO_PROGRAMACION_URL'], '{{') === false ? $CONTENIDO['ACCESO_PROGRAMACION_URL'] : 'index.php?tab=horarios#programas',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><polyline points="12 6 12 12 16 14"/></svg>',
        'externo' => false,
    ),
    array(
        'titulo' => 'Normativas TEG',
        'url'    => isset($CONTENIDO['ACCESO_TEG_URL']) && $CONTENIDO['ACCESO_TEG_URL'] !== '' && strpos($CONTENIDO['ACCESO_TEG_URL'], '{{') === false ? $CONTENIDO['ACCESO_TEG_URL'] : '#contacto',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'externo' => false,
    ),
    array(
        'titulo' => 'Servicio Comunitario',
        'url'    => isset($CONTENIDO['ACCESO_SERVICIO_URL']) && $CONTENIDO['ACCESO_SERVICIO_URL'] !== '' && strpos($CONTENIDO['ACCESO_SERVICIO_URL'], '{{') === false ? $CONTENIDO['ACCESO_SERVICIO_URL'] : '#contacto',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'externo' => false,
    ),
    array(
        'titulo' => 'Campus Virtual UCV',
        'url'    => isset($CONTENIDO['ACCESO_CAMPUS_URL']) && $CONTENIDO['ACCESO_CAMPUS_URL'] !== '' && strpos($CONTENIDO['ACCESO_CAMPUS_URL'], '{{') === false ? $CONTENIDO['ACCESO_CAMPUS_URL'] : 'https://campusvirtual.ucv.ve',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
        'externo' => true,
    ),
    array(
        'titulo' => 'Control de Estudios',
        'url'    => isset($CONTENIDO['ACCESO_CONTROL_URL']) && $CONTENIDO['ACCESO_CONTROL_URL'] !== '' && strpos($CONTENIDO['ACCESO_CONTROL_URL'], '{{') === false ? $CONTENIDO['ACCESO_CONTROL_URL'] : 'https://control.ing.ucv.ve',
        'icono'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
        'externo' => true,
    ),
);
?>
<!-- Módulo 4: Accesos Directos (6 tarjetas de acción rápida) -->
<section id="descubrir" class="grilla accesos-directos">
    <div class="etiqueta"><?php echo placeholder('ETIQUETA_DESCUBRIR'); ?></div>
    <h2 class="titulo-seccion">Accesos Directos</h2>
    <div class="accesos-grid">
        <?php foreach ($accesos as $a): ?>
        <a class="acceso-card" href="<?php echo h($a['url']); ?>"<?php echo $a['externo'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
            <span class="acceso-icono"><?php echo $a['icono']; ?></span>
            <span class="acceso-titulo"><?php echo h($a['titulo']); ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<style>
.accesos-directos { padding: 56px 20px; }
.accesos-directos .titulo-seccion { margin-bottom: 28px; }
.accesos-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    max-width: 1100px;
    margin: 0 auto;
}
.acceso-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 28px 18px;
    background: #fff;
    border: 1px solid rgba(10,31,51,0.12);
    border-radius: 14px;
    text-decoration: none;
    color: var(--azul-profundo);
    box-shadow: 0 8px 24px rgba(10,31,51,0.06);
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    min-height: 150px;
}
.acceso-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 32px rgba(10,31,51,0.12);
    border-color: var(--azul-claro);
    color: var(--azul-profundo);
}
.acceso-icono {
    width: 54px;
    height: 54px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: rgba(61,126,166,0.10);
    color: var(--azul-claro);
}
.acceso-icono svg {
    width: 30px;
    height: 30px;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.acceso-titulo {
    font-size: 1rem;
    font-weight: 700;
    text-align: center;
    line-height: 1.35;
}
@media (max-width: 900px) {
    .accesos-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .accesos-grid { grid-template-columns: 1fr; }
    .acceso-card { min-height: 120px; }
}
</style>
