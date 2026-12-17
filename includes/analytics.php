<?php
/**
 * Integración de Google Analytics / Google Tag Manager
 * Facultad de Ingeniería UCV
 *
 * Lee el ID de seguimiento desde configuracion_sitio (o .env)
 * y lo inyecta de forma condicional en el header/footer.
 */

if (!defined('APP_NAME')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/env_loader.php';

class Analytics {
    private static $gaId = '';
    private static $gtmId = '';
    private static $initialized = false;

    public static function init() {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        // Obtener IDs desde configuración (DB/JSON) o variables de entorno.
        // Se aceptan ambos nombres de variable para compatibilidad con .env
        // existentes: GOOGLE_ANALYTICS_ID / GA_MEASUREMENT_ID y
        // GOOGLE_TAG_MANAGER_ID / GTM_CONTAINER_ID.
        self::$gaId = self::getConfig(
            'GOOGLE_ANALYTICS_ID',
            EnvLoader::get('GOOGLE_ANALYTICS_ID', EnvLoader::get('GA_MEASUREMENT_ID', ''))
        );
        self::$gtmId = self::getConfig(
            'GOOGLE_TAG_MANAGER_ID',
            EnvLoader::get('GOOGLE_TAG_MANAGER_ID', EnvLoader::get('GTM_CONTAINER_ID', ''))
        );
    }

    private static function getConfig($clave, $default = '') {
        global $repository;
        if (isset($repository) && is_object($repository)) {
            try {
                $datos = $repository->read('config_' . $clave);
            } catch (Exception $e) {
                return $default;
            }
            if (is_array($datos)) {
                // Formato lista legacy: [valor]
                if (isset($datos[0]) && is_string($datos[0]) && $datos[0] !== '') {
                    return $datos[0];
                }
                // Formato clave/valor (Supabase config_textos)
                if (isset($datos[$clave]) && is_string($datos[$clave]) && $datos[$clave] !== '') {
                    return $datos[$clave];
                }
            }
        }
        return $default;
    }

    public static function hasAnalytics() {
        return !empty(self::$gaId) || !empty(self::$gtmId);
    }

    /**
     * Imprimir el script de Google Analytics (Universal Analytics / gtag)
     * Debe colocarse en el <head>
     */
    public function renderGaHead() {
        if (empty(self::$gaId)) {
            return '';
        }
        $id = htmlspecialchars(self::$gaId, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id={$id}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{$id}');
</script>
HTML;
    }

    /**
     * Imprimir el noscript de Google Tag Manager
     * Debe colocarse justo después de <body>
     */
    public function renderGtmNoscript() {
        if (empty(self::$gtmId)) {
            return '';
        }
        $id = htmlspecialchars(self::$gtmId, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$id}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;
    }

    /**
     * Imprimir el script de Google Tag Manager
     * Debe colocarse justo después de <body>
     */
    public function renderGtmHead() {
        if (empty(self::$gtmId)) {
            return '';
        }
        $id = htmlspecialchars(self::$gtmId, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0];
j=d.createElement(s);dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','{$id}');</script>
<!-- End Google Tag Manager -->
HTML;
    }
}

// Instancia global
$analytics = new Analytics();
$analytics->init();
?>