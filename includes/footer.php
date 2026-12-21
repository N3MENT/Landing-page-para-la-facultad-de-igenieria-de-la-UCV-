<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
        </main>
    </div>

    <!-- Footer Institucional -->
    <footer class="footer">
        <?php
        $logoEscuela = isset($CONTENIDO['LOGO_ESCUELA_URL']) ? $CONTENIDO['LOGO_ESCUELA_URL'] : '';
        $logoEscuelaValido = ($logoEscuela !== '' && strpos($logoEscuela, '{{') === false);
        $logosOtros = isset($CONTENIDO['LOGOS_OTROS_URL']) ? $CONTENIDO['LOGOS_OTROS_URL'] : '';
        $logosOtrosValido = ($logosOtros !== '' && strpos($logosOtros, '{{') === false);
        ?>
        <div class="footer-interior">
            <div class="footer-bloque-superior">
                <div class="enlaces-footer">
                    <div class="col-enlaces">
                        <h4>Institucional</h4>
                        <ul>
                            <li><a href="https://www.ucv.ve" target="_blank" rel="noopener noreferrer">Portal UCV</a></li>
                            <li><a href="https://www.ing.ucv.ve" target="_blank" rel="noopener noreferrer">Facultad de Ingeniería</a></li>
                            <li><a href="https://www.ucv.ve/" target="_blank" rel="noopener noreferrer">Biblioteca Central</a></li>
                            <li><a href="https://www.instagram.com/eim_ucv/" target="_blank" rel="noopener noreferrer">@eim_ucv</a></li>
                        </ul>
                    </div>
                    <div class="col-enlaces">
                        <h4>Legales</h4>
                        <ul>
                            <li><a href="#"><?php echo placeholder('ENLACE_LEGAL_1'); ?></a></li>
                            <li><a href="#"><?php echo placeholder('ENLACE_LEGAL_2'); ?></a></li>
                            <li><a href="#"><?php echo placeholder('ENLACE_LEGAL_3'); ?></a></li>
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