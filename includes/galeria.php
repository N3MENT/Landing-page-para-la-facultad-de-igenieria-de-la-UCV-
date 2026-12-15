<?php
require_once dirname(__FILE__) . '/../config/config.php';
require_once dirname(__FILE__) . '/functions.php';
if (!function_exists('galeria_src')) {
    function galeria_src($i) {
        global $CONTENIDO;
        $clave = 'GALERIA_ARCHIVO_' . $i;
        $archivo = isset($CONTENIDO[$clave]) ? $CONTENIDO[$clave] : '';
        if ($archivo !== '' && file_exists(dirname(__FILE__) . '/../data/galeria/' . $archivo)) {
            return h('data/galeria/' . rawurlencode($archivo));
        }
        return placeholder('GALERIA_' . $i);
    }
}
?>
<!-- Módulo 6: Carrusel de imágenes con reseñas -->
<section class="galeria">
    <h2 class="titulo-galeria">Reseña</h2>
    <div class="fila-galeria">
        <!-- Ítem 1 -->
        <div class="bloque-foto">
            <div class="placeholder-foto">
                <img data-src="<?php echo galeria_src(1); ?>" alt="[ESPACIO_IMAGEN_GALERIA_1]" class="lazy" width="400" height="300">
            </div>
            <div class="overlay-reseña">
                <h4><?php echo placeholder('NOMBRE_IMAGEN_1'); ?></h4>
                <p class="reseña"><?php echo placeholder('REESENA_1'); ?></p>
            </div>
        </div>
        <!-- Ítem 2 -->
        <div class="bloque-foto">
            <div class="placeholder-foto">
                <img data-src="<?php echo galeria_src(2); ?>" alt="[ESPACIO_IMAGEN_GALERIA_2]" class="lazy" width="400" height="300">
            </div>
            <div class="overlay-reseña">
                <h4><?php echo placeholder('NOMBRE_IMAGEN_2'); ?></h4>
                <p class="reseña"><?php echo placeholder('REESENA_2'); ?></p>
            </div>
        </div>
        <!-- Ítem 3 -->
        <div class="bloque-foto">
            <div class="placeholder-foto">
                <img data-src="<?php echo galeria_src(3); ?>" alt="[ESPACIO_IMAGEN_GALERIA_3]" class="lazy" width="400" height="300">
            </div>
            <div class="overlay-reseña">
                <h4><?php echo placeholder('NOMBRE_IMAGEN_3'); ?></h4>
                <p class="reseña"><?php echo placeholder('REESENA_3'); ?></p>
            </div>
        </div>
    </div>
</section>

<script>
/* Carrusel vanilla ES5 */
function $(e) { return document.querySelector(e); }

var lista = $('.bloque-foto');
var indCont = $('.indicadores');
var indicadores = indCont ? indCont.children : [];
var actual = 0;
var total = lista ? lista.length : 0;
var autoTimer;

function mostrar(idx) {
    var i;
    for (i = 0; i < total; i++) {
        lista[i].style.display = 'none';
        if (indicadores.length > 0) indicadores[i].className = 'indicador';
    }
    if (idx >= total) idx = 0;
    if (idx < 0) idx = total - 1;
    lista[idx].style.display = 'block';
    if (indicadores.length > 0) indicadores[idx].className = 'indicador activo';
}

function sig() { actual++; mostrar(actual); }
function ant() { actual--; mostrar(actual); }

if (lista && lista.length > 0) {
    // Eventos de controles
    var izq = $('.control-izquierda');
    var der = $('.control-derecha');
    if (izq) addEvent(izq, 'click', ant);
    if (der) addEvent(der, 'click', sig);
    
    // Eventos de indicadores
    var ind = $('.indicadores');
    if (ind) {
        var i;
        for (i = 0; i < ind.children.length; i++) {
            (function(i) {
                addEvent(ind.children[i], 'click', function() {
                    actual = i;
                    mostrar(actual);
                });
            })(i);
        }
    }
    
    // Auto-play
    autoTimer = setInterval(sig, 5000);
    
    // Pausar al pasar el mouse
    var cont = $('.galeria');
    if (cont) {
        addEvent(cont, 'mouseover', function() { clearInterval(autoTimer); });
        addEvent(cont, 'mouseout', function() { autoTimer = setInterval(sig, 5000); });
    }
    
    // Inicializar
    mostrar(0);
}

// Helper ES5
function addEvent(elem, tipo, fn) {
    if (elem.addEventListener) elem.addEventListener(tipo, fn, false);
    else if (elem.attachEvent) elem.attachEvent('on' + tipo, fn);
}
</script>
<style>
/* Estilos carrusel */
.galeria { padding: 70px 20px; background: linear-gradient(135deg, var(--azul-profundo) 0%, var(--pizarra) 100%); color: #fff; position: relative; text-align: center; }
.titulo-galeria { color: #fff; font-size: 2rem; margin: 0 0 30px; }
.fila-galeria { display: flex; gap: 15px; justify-content: center; flex-wrap: wrap; position: relative; }
.bloque-foto { flex: 1; min-width: 300px; max-width: 400px; position: relative; overflow: hidden; border-radius: 16px; box-shadow: 0 15px 50px rgba(0,0,0,0.1); transition: all 0.4s ease; }
.bloque-foto:hover { transform: translateY(-10px); box-shadow: 0 25px 70px rgba(0,0,0,0.15); }
.overlay-reseña { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(10,31,51,0.8); color: #fff; padding: 20px; transform: translateY(100%); transition: transform 0.3s ease; opacity: 0; }
.bloque-foto:hover .overlay-reseña { transform: translateY(0); opacity: 1; }
.overlay-reseña h4 { margin: 0 0 8px 0; font-size: 1rem; color: #fff; }
.overlay-reseña p { margin: 0; font-size: 0.85rem; color: rgba(255,255,255,0.8); line-height: 1.4; }
</style>