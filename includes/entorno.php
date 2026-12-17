<?php require_once dirname(__FILE__) . '/../config/config.php'; ?>
<!-- Módulo 10: Banner de Entorno -->
<section id="entorno" class="entorno">
    <div class="entorno-contenido">
        <h2><?php echo placeholder('TITULAR_ENTORNO'); ?></h2>
        <p><?php echo placeholder('TEXTO_ENTORNO'); ?></p>
        <a class="btn-entorno" href="#contacto"><?php echo placeholder('CTA_ENTORNO'); ?></a>
    </div>

    <!-- Formulario de contacto AJAX -->
    <div id="contacto" style="padding: 50px 20px; max-width: 600px; margin: 0 auto; background: #fff; border-radius: 20px; box-shadow: 0 20px 60px rgba(10,31,51,0.1);">
        <h3 style="color: var(--azul-profundo); margin-bottom: 25px; text-align: center;">Contacto / Visita</h3>
        <form method="post" action="includes/api_contacto.php" data-ajax="true" id="formContacto" aria-label="Formulario de contacto">
            <div class="campo" style="margin-bottom: 20px;">
                <label for="contactoNombre">Nombre</label>
                <input type="text" name="nombre" id="contactoNombre" required placeholder="Tu nombre completo">
            </div>
            <div class="campo" style="margin-bottom: 20px;">
                <label for="contactoEmail">Correo electrónico</label>
                <input type="email" name="email" id="contactoEmail" required placeholder="tu@correo.com">
            </div>
            <div class="campo" style="margin-bottom: 20px;">
                <label for="contactoAsunto">Asunto</label>
                <input type="text" name="asunto" id="contactoAsunto" placeholder="Motivo de tu consulta">
            </div>
            <div class="campo" style="margin-bottom: 25px;">
                <label for="contactoMensaje">Mensaje</label>
                <textarea name="mensaje" id="contactoMensaje" rows="5" required placeholder="¿En qué te podemos ayudar?"></textarea>
            </div>
            <button type="submit" name="enviar_contacto" class="btn-entorno" style="width: 100%; background: var(--azul-profundo);">Enviar mensaje</button>
        </form>
    </div>
</section>