/* ============================================================
   Facultad de Ingeniería - JavaScript Vanilla ES5
   Sprint 3: Toast notifications, AJAX forms, Accessibility
   ============================================================ */

var btnScroll, overlay, drawerMenu, btnCerrarMenu;

/* ---------- Toast Notification System ---------- */
var Toast = {
    container: null,
    init: function() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            this.container.setAttribute('role', 'region');
            this.container.setAttribute('aria-live', 'polite');
            this.container.setAttribute('aria-label', 'Notificaciones');
            document.body.appendChild(this.container);
        }
        return this.container;
    },
    show: function(message, type, duration) {
        type = type || 'info';
        duration = duration || 4000;
        var container = this.init();
        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        var icon = type === 'success' ? '✓' : (type === 'error' ? '✕' : 'ℹ');
        toast.innerHTML = '<span class="toast-icon" aria-hidden="true">' + icon + '</span><span class="toast-message">' + message + '</span>';
        container.appendChild(toast);
        // Force reflow for animation
        toast.offsetHeight;
        toast.className += ' toast-show';
        var self = this;
        setTimeout(function() {
            self.hide(toast);
        }, duration);
        return toast;
    },
    hide: function(toast) {
        if (!toast) return;
        toast.className = toast.className.replace(' toast-show', '');
        setTimeout(function() {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    },
    success: function(msg, dur) { return this.show(msg, 'success', dur); },
    error: function(msg, dur) { return this.show(msg, 'error', dur); },
    info: function(msg, dur) { return this.show(msg, 'info', dur); }
};

/* ---------- AJAX Form Handler ---------- */
var AjaxForm = {
    init: function() {
        var forms = document.querySelectorAll('form[data-ajax="true"]');
        for (var i = 0; i < forms.length; i++) {
            this.bindForm(forms[i]);
        }
    },
    bindForm: function(form) {
        if (form.dataset.ajaxBound) return;
        form.dataset.ajaxBound = 'true';
        var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        var originalBtnText = submitBtn ? (submitBtn.textContent || submitBtn.value) : '';
        
        function setLoading(isLoading) {
            if (!submitBtn) return;
            if (isLoading) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = originalBtnText;
                submitBtn.innerHTML = '<span class="spinner" aria-hidden="true"></span> Procesando...';
                submitBtn.setAttribute('aria-busy', 'true');
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = submitBtn.dataset.originalText || originalBtnText;
                submitBtn.removeAttribute('aria-busy');
            }
        }
        
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validate form
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            setLoading(true);
            
            var formData = new FormData(form);
            var action = form.getAttribute('action') || window.location.href;
            var method = (form.getAttribute('method') || 'POST').toUpperCase();
            
            var requestUrl = action;
            var requestInit = {
                method: method,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            
            if (method === 'GET' || method === 'HEAD') {
                // GET no admite body: los datos van en la query string
                // (evita el TypeError "Request with GET/HEAD method cannot have body")
                var qs = new URLSearchParams(formData).toString();
                if (qs) {
                    requestUrl = action + (action.indexOf('?') === -1 ? '?' : '&') + qs;
                }
            } else {
                requestInit.body = formData;
            }
            
            fetch(requestUrl, requestInit)
            .then(function(response) {
                return response.json().catch(function() {
                    return response.text().then(function(text) {
                        return { success: response.ok, message: text };
                    });
                });
            })
            .then(function(data) {
                setLoading(false);
                if (data.success) {
                    Toast.success(data.message || 'Operación realizada correctamente');
                    if (data.redirect) {
                        setTimeout(function() { window.location.href = data.redirect; }, 1000);
                    } else if (form.dataset.ajaxSuccess) {
                        // Custom success callback
                        var fn = new Function('data', 'form', form.dataset.ajaxSuccess);
                        fn(data, form);
                    }
                } else {
                    Toast.error(data.message || 'Error en la operación');
                }
            })
            .catch(function(err) {
                setLoading(false);
                Toast.error('Error de conexión: ' + err.message);
            });
        });
    }
};

/* ---------- Accessibility Enhancements ---------- */
var Accessibility = {
    init: function() {
        this.addFocusStyles();
        this.enhanceKeyboardNav();
        this.addAriaLabels();
        this.handleReducedMotion();
    },
    addFocusStyles: function() {
        // Ensure visible focus outline for keyboard navigation
        var style = document.createElement('style');
        style.textContent = 
            ':focus { outline: 3px solid #3d7ea6 !important; outline-offset: 2px !important; }' +
            ':focus:not(:focus-visible) { outline: none !important; }' +
            ':focus-visible { outline: 3px solid #3d7ea6 !important; outline-offset: 2px !important; }' +
            'button:focus, a:focus, input:focus, select:focus, textarea:focus { outline: 3px solid #3d7ea6 !important; outline-offset: 2px !important; }';
        document.head.appendChild(style);
    },
    enhanceKeyboardNav: function() {
        // Trap focus in modals/drawers
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Tab' || e.keyCode === 9) {
                var activeDrawer = document.querySelector('.drawer.activo');
                if (activeDrawer) {
                    var focusable = activeDrawer.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])');
                    if (focusable.length === 0) return;
                    var first = focusable[0];
                    var last = focusable[focusable.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }
            // ESC to close drawers
            if (e.key === 'Escape' || e.keyCode === 27) {
                var drawers = document.querySelectorAll('.drawer.activo');
                for (var i = 0; i < drawers.length; i++) {
                    drawers[i].className = 'drawer';
                    drawers[i].style.display = 'none';
                }
                var overlay = document.getElementById('drawerOverlay');
                if (overlay) {
                    overlay.style.display = 'none';
                    overlay.style.opacity = '0';
                    overlay.style.visibility = 'hidden';
                }
            }
        });
    },
    addAriaLabels: function() {
        // Add aria-labels to icon-only buttons
        var iconButtons = document.querySelectorAll('button:not([aria-label]):not([aria-labelledby]), a.btn-cta:not([aria-label])');
        for (var i = 0; i < iconButtons.length; i++) {
            var btn = iconButtons[i];
            var text = btn.textContent.trim();
            if (text && text.length < 30) {
                btn.setAttribute('aria-label', text);
            }
        }
        // Add aria-controls to drawer toggles
        var drawerToggles = document.querySelectorAll('[data-drawer-target]');
        for (var j = 0; j < drawerToggles.length; j++) {
            var target = drawerToggles[j].getAttribute('data-drawer-target');
            if (target) {
                drawerToggles[j].setAttribute('aria-controls', target);
                drawerToggles[j].setAttribute('aria-expanded', 'false');
            }
        }
    },
    handleReducedMotion: function() {
        // Respect prefers-reduced-motion
        var mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        if (mediaQuery.matches) {
            var style = document.createElement('style');
            style.textContent = 
                '*, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }';
            document.head.appendChild(style);
        }
    }
};

/* ---------- Lazy Loading for Images ---------- */
var LazyLoad = {
    init: function() {
        if ('IntersectionObserver' in window) {
            this.observer = new IntersectionObserver(this.onIntersection.bind(this), {
                rootMargin: '100px 0px',
                threshold: 0.01
            });
            this.observe();
        } else {
            // Fallback for older browsers
            this.loadAll();
        }
    },
    observe: function() {
        var images = document.querySelectorAll('img[data-src], img.lazy');
        for (var i = 0; i < images.length; i++) {
            this.observer.observe(images[i]);
        }
    },
    onIntersection: function(entries) {
        for (var i = 0; i < entries.length; i++) {
            var entry = entries[i];
            if (entry.isIntersecting) {
                this.loadImage(entry.target);
                this.observer.unobserve(entry.target);
            }
        }
    },
    loadImage: function(img) {
        var src = img.getAttribute('data-src') || img.getAttribute('data-original');
        if (src) {
            img.src = src;
            img.removeAttribute('data-src');
            img.removeAttribute('data-original');
            img.classList.add('lazy-loaded');
        }
    },
    loadAll: function() {
        var images = document.querySelectorAll('img[data-src]');
        for (var i = 0; i < images.length; i++) {
            this.loadImage(images[i]);
        }
    }
};

/* ---------- Hero Video Optimization ---------- */
var HeroVideo = {
    init: function() {
        var video = document.querySelector('.hero video');
        if (video) {
            // Set preload to metadata only
            video.preload = 'metadata';
            // Pause when not visible
            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            video.play().catch(function() {});
                        } else {
                            video.pause();
                        }
                    });
                }, { threshold: 0.5 });
                observer.observe(video);
            }
        }
    }
};

/* ---------- Utility Functions ---------- */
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
        // Focus trap
        var focusable = drawers[idx].querySelector('a[href], button, input, select, textarea');
        if (focusable) focusable.focus();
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

/* ---------- Tablón de noticias: cambiar de página ---------- */
var NoticiasCarrusel = {
    seccion: null,
    paginas: [],
    actual: 0,
    contador: null,

    init: function() {
        this.seccion = document.querySelector('.noticias');
        if (!this.seccion) return;

        var nodos = this.seccion.querySelectorAll('.noticia-pagina');
        for (var i = 0; i < nodos.length; i++) {
            this.paginas.push(nodos[i]);
        }
        if (this.paginas.length < 2) return; // una sola página: nada que cambiar

        this.contador = this.seccion.querySelector('.noticias-contador');
        this.mostrar(0);

        var self = this;
        var sig = this.seccion.querySelector('.btn-noticias-siguiente');
        var ant = this.seccion.querySelector('.btn-noticias-anterior');
        if (sig) {
            addEvent(sig, 'click', function(e) {
                if (e && e.preventDefault) e.preventDefault();
                self.siguiente();
            });
        }
        if (ant) {
            addEvent(ant, 'click', function(e) {
                if (e && e.preventDefault) e.preventDefault();
                self.anterior();
            });
        }
    },

    mostrar: function(n) {
        if (this.paginas.length === 0) return;
        var total = this.paginas.length;
        this.actual = ((n % total) + total) % total; // ciclo circular

        for (var i = 0; i < total; i++) {
            this.paginas[i].style.display = (i === this.actual) ? 'block' : 'none';
        }
        if (this.contador) {
            var texto = (this.actual + 1) + ' / ' + total;
            if (this.contador.textContent !== undefined) {
                this.contador.textContent = texto;
            } else {
                this.contador.innerHTML = texto;
            }
        }

        // Cargar de inmediato las imágenes lazy de la página visible
        var visibles = this.paginas[this.actual].querySelectorAll('img[data-src]');
        for (var j = 0; j < visibles.length; j++) {
            if (typeof LazyLoad !== 'undefined' && LazyLoad.loadImage) {
                LazyLoad.loadImage(visibles[j]);
            }
        }
    },

    siguiente: function() { this.mostrar(this.actual + 1); },
    anterior: function() { this.mostrar(this.actual - 1); }
};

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
    
    // Sprint 3: Initialize new features
    Toast.init();
    AjaxForm.init();
    Accessibility.init();
    LazyLoad.init();
    HeroVideo.init();
    NoticiasCarrusel.init();
}

if (window.addEventListener) {
    window.addEventListener('load', init, false);
} else if (window.attachEvent) {
    window.attachEvent('onload', init);
}