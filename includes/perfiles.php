<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo 7: Cita Destacada y Perfil -->
<section class="perfiles">
    <div class="collage">
        <!-- Cita destacada (lado principal) -->
        <div class="retrato principal">
            <div class="anillo-azul">
                <?php
                global $CONTENIDO;
                $fotoPersona = isset($CONTENIDO['FOTO_PERSONA_ARCHIVO']) ? $CONTENIDO['FOTO_PERSONA_ARCHIVO'] : '';
                $rutaFoto = dirname(__FILE__) . '/../data/perfiles/' . $fotoPersona;
                if ($fotoPersona !== '' && file_exists($rutaFoto)) {
                    echo '<img data-src="data/perfiles/' . h(rawurlencode($fotoPersona)) . '" alt="[FOTO_PERSONA]" class="lazy" width="240" height="240">';
                } else {
                    echo '<span class="espacio-img">[ESPACIO_IMAGEN_PERSONA]</span>';
                }
                ?>
            </div>
            <blockquote><?php echo placeholder('CITA_DESTACADA'); ?></blockquote>
            <p><strong><?php echo placeholder('NOMBRE_PERSONA'); ?></strong></p>
            <a href="perfil_completo.php" class="btn-volver" style="display:inline-block;padding:8px 16px;background:var(--azul-profundo);color:#fff;border-radius:8px;font-size:0.9rem;text-decoration:none;margin-top:10px;">Ver perfil completo</a>
        </div>
    </div>
</section>

<!-- Perfil completo (archivo separado) -->
<div style="display:none;">
    <h2>Perfil Completo - <?php echo placeholder('NOMBRE_PERSONA'); ?></h2>
    <p><strong>Biografía:</strong> <?php echo placeholder('BIOGRAFIA'); ?></p>
    <h3>Bibliografía</h3>
    <ul>
        <?php
        $biblio = explode("\n", placeholder('BIBLIOGRAFIA'));
        foreach ($biblio as $item) {
            if (trim($item) !== '') {
                echo '<li>' . h(trim($item)) . '</li>';
            }
        }
        ?>
    </ul>
</div>

<style>
/* Estilos perfil */
.perfiles { padding: 70px 20px; background: linear-gradient(135deg, #fafafa 0%, #f0f4f8 100%); text-align: center; }
.collage { position: relative; max-width: 1000px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; padding: 40px 0; }
.retrato { position: relative; transition: all 0.4s ease; }
.retrato.principal { flex: 0 0 300px; }
.anillo-azul {
    border: 5px solid var(--azul-profundo); border-radius: 16px;
    width: 240px; height: 240px; overflow: hidden; display: inline-block;
    background: rgba(10, 31, 51, 0.10);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    box-shadow: inset 0 0 0 1px rgba(61, 126, 166, 0.35), 0 10px 40px rgba(10, 31, 51, 0.3);
    animation: anilloPulse 4s ease-in-out infinite;
}
.anillo-azul img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.4s ease; }
.anillo-azul .espacio-img { display: flex; align-items: center; justify-content: center; height: 100%; color: #999; font-size: 12px; text-align: center; padding: 10px; }
@keyframes anilloPulse {
    0%, 100% { box-shadow: 0 10px 40px rgba(10, 31, 51, 0.3); }
    50% { box-shadow: 0 10px 60px rgba(61, 126, 166, 0.5); }
}
.retrato.principal blockquote { font-family: Georgia, serif; font-size: 1.3rem; font-style: italic; margin: 15px 0; color: #333; line-height: 1.5; }
.retrato.principal:hover .anillo-azul img { transform: scale(1.05); }
.btn-volver { display: inline-block; padding: 8px 16px; background: var(--azul-profundo); color: #fff; border-radius: 8px; font-size: 0.9rem; text-decoration: none; margin-top: 10px; transition: all 0.3s ease; }
.btn-volver:hover { background: var(--azul-claro); transform: translateY(-2px); }
</style>