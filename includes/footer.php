<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';
?>
        </main>
    </div>

    <!-- Footer Institucional -->
    <footer class="footer">
        <?php
        $logoEscuela = isset($CONTENIDO['LOGO_ESCUELA_URL']) ? $CONTENIDO['LOGO_ESCUELA_URL'] : '';
        $logoEscuelaValido = ($logoEscuela !== '' && strpos($logoEscuela, '{{') === false);
        $logosOtros = isset($CONTENIDO['LOGOS_OTROS_URL']) ? $CONTENIDO['LOGOS_OTROS_URL'] : '';
        $logosOtrosValido = ($logosOtros !== '' && strpos($logosOtros, '{{') === false);

        $enlacesInstitucionales = array(
            array('clave' => 'ENLACE_INST_1', 'url_clave' => 'ENLACE_INST_1_URL', 'texto' => 'Portal UCV', 'url' => 'https://www.ucv.ve/'),
            array('clave' => 'ENLACE_INST_2', 'url_clave' => 'ENLACE_INST_2_URL', 'texto' => 'Facultad de Ingeniería', 'url' => 'https://www.ing.ucv.ve/'),
            array('clave' => 'ENLACE_INST_3', 'url_clave' => 'ENLACE_INST_3_URL', 'texto' => 'Biblioteca Central', 'url' => 'http://biblioteca.ucv.ve/portalbc/sibucv.php'),
            array('clave' => 'ENLACE_INST_4', 'url_clave' => 'ENLACE_INST_4_URL', 'texto' => '@eim_ucv', 'url' => 'https://www.instagram.com/eim_ucv/'),
        );
        $enlacesLegales = array(
            array('clave' => 'ENLACE_LEGAL_1', 'url_clave' => 'ENLACE_LEGAL_1_URL', 'texto' => 'Aviso de privacidad', 'url' => 'aviso-de-privacidad.php'),
            array('clave' => 'ENLACE_LEGAL_2', 'url_clave' => 'ENLACE_LEGAL_2_URL', 'texto' => 'Términos de uso', 'url' => 'terminos-de-uso.php'),
            array('clave' => 'ENLACE_LEGAL_3', 'url_clave' => 'ENLACE_LEGAL_3_URL', 'texto' => 'Canal de contacto', 'url' => 'comisiones-tramites.php#contacto'),
        );

        if (!function_exists('texto_enlace_footer')) {
            function texto_enlace_footer($clave, $defecto) {
                global $CONTENIDO;
                $valor = isset($CONTENIDO[$clave]) ? trim((string)$CONTENIDO[$clave]) : '';
                if ($valor === '' || strpos($valor, '{{') !== false) { return $defecto; }
                return $valor;
            }
        }
        if (!function_exists('url_enlace_footer')) {
            function url_enlace_footer($clave, $defecto) {
                global $CONTENIDO;
                return destino_url(isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '', $defecto, array('#'));
            }
        }
        ?>
        <div class="footer-interior">
            <div class="footer-bloque-superior">
                <div class="enlaces-footer">
                    <div class="col-enlaces">
                        <h4>Institucional</h4>
                        <ul>
                            <?php foreach ($enlacesInstitucionales as $i => $enlace): ?>
                                <li><a href="<?php echo h(url_enlace_footer($enlace['url_clave'], $enlace['url'])); ?>" target="_blank" rel="noopener noreferrer"><?php echo h(texto_enlace_footer($enlace['clave'], $enlace['texto'])); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="col-enlaces">
                        <h4>Legales</h4>
                        <ul>
                            <?php foreach ($enlacesLegales as $enlace): ?>
                                <li><a href="<?php echo h(url_enlace_footer($enlace['url_clave'], $enlace['url'])); ?>"><?php echo h(texto_enlace_footer($enlace['clave'], $enlace['texto'])); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php if ($logosOtrosValido): ?>
                <div class="footer-logos-otros">
                    <img src="<?php echo h($logosOtros); ?>" alt="Otros logos institucionales">
                </div>
                <?php endif; ?>
            </div>

            <div class="footer-final">
                <div class="datos-footer">
                    <div><strong><?php echo placeholder('NOMBRE_INSTITUCION'); ?></strong></div>
                    <div><?php echo placeholder('DIRECCION'); ?></div>
                    <div>Tel: <?php echo placeholder('TELEFONO'); ?></div>
                    <div><?php echo placeholder('COPYRIGHT'); ?></div>
                </div>
                <?php if ($logoEscuelaValido): ?>
                <div class="escudo-footer">
                    <img src="<?php echo h($logoEscuela); ?>" alt="Logo Escuela de Ingeniería">
                </div>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <script src="<?php echo h(BASE_URL); ?>assets/js/main.js"></script>
    <script>
    // Fallback inline: cerrar menú al navegar
    (function(){
        function addEvent(elem,tipo,fn){
            if(!elem) return;
            if(elem.addEventListener) elem.addEventListener(tipo,fn,false);
            else if(elem.attachEvent) elem.attachEvent('on'+tipo,fn);
        }
        function cerrarMenu(){
            var t=document.getElementById('menu-toggle');
            if(t) t.checked=false;
        }
        function init(){
            var links=document.getElementsByTagName('a');
            for(var i=0;i<links.length;i++){
                if((' '+links[i].className+' ').indexOf(' drawer-link ')>-1){
                    addEvent(links[i],'click',cerrarMenu);
                }
            }
        }
        if(window.addEventListener) window.addEventListener('load',init,false);
        else if(window.attachEvent) window.attachEvent('onload',init);
    })();
    </script>
</body>
</html>