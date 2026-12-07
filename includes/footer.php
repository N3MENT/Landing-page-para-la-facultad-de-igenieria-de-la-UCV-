<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
    </div>

    <!-- Footer Institucional -->
    <footer class="footer">
        <div class="footer-bloque-izq">
            <div class="escudo-footer">[ESPACIO_ESCUDO_PIE]</div>
            <div class="datos-footer">
                <div><strong><?php echo placeholder('NOMBRE_INSTITUCION'); ?></strong></div>
                <div><?php echo placeholder('DIRECCION'); ?></div>
                <div>Tel: <?php echo placeholder('TELEFONO'); ?></div>
                <div><?php echo placeholder('COPYRIGHT'); ?></div>
            </div>
        </div>
        <div class="footer-bloque-der">
            <div class="enlaces-footer">
                <div class="col-enlaces">
                    <h4>Institucional</h4>
                    <ul>
                        <li><a href="#"><?php echo placeholder('ENLACE_INST_1'); ?></a></li>
                        <li><a href="#"><?php echo placeholder('ENLACE_INST_2'); ?></a></li>
                        <li><a href="#"><?php echo placeholder('ENLACE_INST_3'); ?></a></li>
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
        </div>
    </footer>

    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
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