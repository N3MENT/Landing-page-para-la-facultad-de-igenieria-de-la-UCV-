<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/error_handler.php';
require_once 'includes/bootstrap.php';

$tituloPagina = 'Comisiones y Trámites';
?>
<?php include 'includes/header.php'; ?>

<section class="pagina-interna">
    <div class="pagina-contenedor">
        <p class="pagina-eyebrow">Gestión académica</p>
        <h1>Comisiones y Trámites</h1>
        <p class="pagina-intro">Encuentra los canales para consultar normativas de trabajo especial de grado, servicio comunitario, inscripciones y enviar una solicitud a la Escuela.</p>

        <div class="pagina-grid">
            <article class="pagina-card" id="teg">
                <h2>Trabajo Especial de Grado</h2>
                <p>Consulta las convocatorias, cronogramas de recepción y defensas publicadas en la cartelera informativa. Para dudas sobre normativa vigente, utiliza el canal de contacto.</p>
                <a href="noticias.php?categoria=Tr%C3%A1mites">Ver convocatorias de TEG</a>
            </article>

            <article class="pagina-card" id="servicio">
                <h2>Servicio Comunitario</h2>
                <p>La Escuela orienta a los estudiantes sobre los proyectos y requisitos del servicio comunitario. Escribe para solicitar orientación o reportar una incidencia.</p>
                <a href="#contacto">Solicitar orientación</a>
            </article>

            <article class="pagina-card" id="inscripciones">
                <h2>Inscripciones y Control de Estudios</h2>
                <p>Para inscripción de asignaturas, pensum, notas y trámites académicos, consulta el portal institucional de Control de Estudios de la Facultad.</p>
                <a href="https://www.ing.ucv.ve/ce" target="_blank" rel="noopener noreferrer">Ir a Control de Estudios</a>
            </article>
        </div>

        <div id="contacto" style="scroll-margin-top: 24px;">
            <h2 style="margin-top: 44px;">Envíanos tu solicitud</h2>
            <p>Tu mensaje se registra en el canal de contacto de la Escuela para su seguimiento.</p>

            <form class="pagina-formulario" method="post" action="includes/api_contacto.php" data-ajax="true" id="formContactoTramites" aria-label="Formulario de trámites y solicitudes">
                <div class="campo">
                    <label for="tramiteNombre">Nombre y apellido</label>
                    <input type="text" name="nombre" id="tramiteNombre" required placeholder="Tu nombre completo">
                </div>
                <div class="campo">
                    <label for="tramiteEmail">Correo electrónico</label>
                    <input type="email" name="email" id="tramiteEmail" required placeholder="tu@correo.com">
                </div>
                <div class="campo">
                    <label for="tramiteAsunto">Asunto</label>
                    <input type="text" name="asunto" id="tramiteAsunto" required placeholder="Ej.: Consulta sobre TEG">
                </div>
                <div class="campo">
                    <label for="tramiteMensaje">Mensaje</label>
                    <textarea name="mensaje" id="tramiteMensaje" rows="5" required placeholder="Cuéntanos con detalle tu solicitud."></textarea>
                </div>
                <button type="submit" name="enviar_contacto" class="btn-cta">Enviar solicitud</button>
            </form>
        </div>

        <a class="btn-volver" href="index.php">Volver al inicio</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
