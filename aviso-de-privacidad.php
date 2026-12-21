<?php
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Aviso de privacidad';
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor" style="max-width: 880px;">
        <p class="pagina-eyebrow">Información legal</p>
        <h1>Aviso de privacidad</h1>
        <p class="pagina-intro">Este aviso explica cómo trata la Escuela de Ingeniería Mecánica UCV los datos que nos envías a través de este sitio.</p>

        <h2>Datos que recopilamos</h2>
        <p>Cuando utilizas los formularios de contacto o trámites, recibimos los campos que tú completas (nombre, correo electrónico, asunto y mensaje), además de datos técnicos básicos necesarios para procesar la solicitud.</p>

        <h2>Finalidad</h2>
        <p>Los datos se usan únicamente para gestionar y dar seguimiento a consultas, solicitudes y reportes, así como para cumplir con las funciones académicas y administrativas de la Escuela.</p>

        <h2>Almacenamiento</h2>
        <p>La información se guarda en la plataforma de persistencia configurada para este sitio. El acceso a esos datos está restringido al personal autorizado de la Escuela.</p>

        <h2>Cookies y analítica</h2>
        <p>El sitio puede cargar herramientas de medición de audiencia configuradas por la institución. Puedes limitar el uso de cookies desde la configuración de tu navegador.</p>

        <h2>Tus derechos</h2>
        <p>Puedes solicitar acceso, corrección o eliminación de tus datos personales escribiendo a través del <a href="comisiones-tramites.php#contacto">canal de contacto</a> e indicando el motivo de tu solicitud.</p>

        <h2>Cambios</h2>
        <p>Este aviso puede actualizarse para reflejar cambios en el sitio o en los procedimientos institucionales. La versión vigente es la que se publica en esta página.</p>

        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
