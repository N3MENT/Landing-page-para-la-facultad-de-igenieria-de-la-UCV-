/* ============================================================
   Facultad de Ingeniería - JavaScript Vanilla ES5
   ============================================================ */

var btnScroll, overlay, drawerMenu, btnCerrarMenu;

function getByClass(clase) {
    if (document.getElementsByClassName) {
        return document.getElementsByClassName(clase);
    }
    var resultados = [], nodos = document.getElementsByTagName('*');
    for (var i = 0; i < nodos.length; i++) {
        if (nodos[i].nodeType === 1 && (' ' + nodos[i].className + ' ').indexOf(' ' + clase + ' ') > -1) {
            resultados.push(nodos[i]);
        }
    }
    return resultados;
}

function addEvent(elem, tipo, fn) {
    if (!elem) return;
    if (elem.addEventListener) {
        elem.addEventListener(tipo, fn, false);
    } else if (elem.attachEvent) {
        elem.attachEvent('on' + tipo, fn);
    }
}

function mostrarDrawer(idx) {
    if (overlay) {
        overlay.style.display = 'block';
        overlay.style.opacity = '1';
        overlay.style.visibility = 'visible';
    }
    var drawers = getByClass('drawer');
    for (var i = 0; i < drawers.length; i++) {
        drawers[i].style.display = 'none';
        drawers[i].className = 'drawer';
    }
    if (drawers[idx]) {
        drawers[idx].style.display = 'block';
        drawers[idx].className = 'drawer activo';
    }
}

function ocultarDrawers() {
    if (overlay) {
        overlay.style.display = 'none';
        overlay.style.opacity = '0';
        overlay.style.visibility = 'hidden';
    }
    var drawers = getByClass('drawer');
    for (var i = 0; i < drawers.length; i++) {
        drawers[i].style.display = 'none';
        drawers[i].className = 'drawer';
    }
}

function activarPestanaPorURL() {
    var qs = location.search || '';
    var mTab = qs.match(/[?&]tab=([^&]*)/);
    if (!mTab) return;
    var tabId = 'tab-' + mTab[1];
    var panel = document.getElementById(tabId);
    if (!panel) return;
    var panels = getByClass('tab-panel');
    for (var i = 0; i < panels.length; i++) {
        panels[i].style.display = 'none';
    }
    var btns = getByClass('pestana');
    for (var j = 0; j < btns.length; j++) {
        btns[j].className = 'pestana';
    }
    panel.style.display = 'block';
    for (var b = 0; b < btns.length; b++) {
        if (btns[b].getAttribute && btns[b].getAttribute('data-tab') === mTab[1]) {
            btns[b].className = 'pestana activa';
        }
    }
}

function init() {
    btnScroll = document.getElementById('btnScrollMenu');
    overlay = document.getElementById('drawerOverlay');
    btnCerrarMenu = document.getElementById('cerrarDrawerMenu');

    if (btnScroll) {
        addEvent(btnScroll, 'click', function() { mostrarDrawer(0); });
        addEvent(window, 'scroll', function() {
            if (btnScroll) btnScroll.style.display = 'block';
        });
    }

    if (btnCerrarMenu) {
        addEvent(btnCerrarMenu, 'click', ocultarDrawers);
    }

    if (overlay) {
        addEvent(overlay, 'click', ocultarDrawers);
    }

    var enlaces = document.getElementsByTagName('a');
    for (var i = 0; i < enlaces.length; i++) {
        (function(link) {
            addEvent(link, 'click', function() {
                var padre = link.parentNode;
                var abuelo = padre ? padre.parentNode : null;
                if (abuelo && (' ' + abuelo.className + ' ').indexOf(' drawer ') > -1) {
                    ocultarDrawers();
                }
            });
        })(enlaces[i]);
    }

    activarPestanaPorURL();
}

if (window.addEventListener) {
    window.addEventListener('load', init, false);
} else if (window.attachEvent) {
    window.attachEvent('onload', init);
}