<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
requiereAdmin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel Docente - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrap">
        <aside class="admin-sidebar">
            <h3>Panel Docente</h3>
            <ul>
                <li><a href="index.php" class="activo">Dashboard</a></li>
                <li><a href="horarios.php">Horarios</a></li>
                <li><a href="eventos.php">Calendario / Eventos</a></li>
                <li><a href="servicios-academicos.php">Servicios académicos (PDFs)</a></li>
                <li><a href="precios.php">Precios</a></li>
                <li><a href="textos.php">Textos y Contenidos</a></li>
                <li><a href="investigacion.php">Investigación</a></li>
                <li><a href="biblioteca.php">Biblioteca</a></li>
                <li><a href="centro-estudiantes.php">Centro de Estudiantes</a></li>
                <li><a href="galeria.php">Reseñas</a></li>
                <li><a href="departamentos.php">Departamentos</a></li>
                <li><a href="departamentos-contenido.php">Contenido de Departamentos</a></li>
                <li><a href="perfiles.php">Perfil / Bibliografía</a></li>
                <li><a href="pensum.php">Pensum</a></li>
                <li><a href="aspirantes.php">Aspirantes / Contactos</a></li>
                <li><a href="../index.php">Ver sitio público</a></li>
                <li><a href="credenciales.php">Cambiar Clave/Usuario</a></li>
            </ul>
            <br>
            <a href="logout.php" style="color:#ffb3b3;">Cerrar sesión</a>
        </aside>
        <main class="admin-main">
            <h1>Panel de Administración Docente</h1>
            <a class="btn-volver" href="../index.php">← Volver al sitio público</a>

            <div class="msg">
                Bienvenido, <strong><?php echo h(isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : ''); ?></strong>.
                Gestione el sitio desde los módulos del menú izquierdo.
            </div>

            <div class="grupo">
                <h3>Acciones Rápidas</h3>
                <div style="display:flex; gap:15px; flex-wrap:wrap;">
                    <a class="btn-guardar" href="horarios.php">Gestionar Horarios</a>
                    <a class="btn-guardar" href="eventos.php">Calendario / Eventos</a>
                    <a class="btn-guardar" href="servicios-academicos.php">Servicios académicos (PDFs)</a>
                    <a class="btn-guardar" href="departamentos-contenido.php">Contenido de Departamentos</a>
                    <a class="btn-guardar" href="textos.php">Editar Textos</a>
                    <a class="btn-guardar" href="centro-estudiantes.php">Centro de Estudiantes</a>
                    <a class="btn-guardar" href="perfiles.php">Modificar Perfil / Bibliografía</a>
                    <button class="btn-guardar" onclick="actualizarSitio()">Actualizar Sitio</button>
                </div>
            </div>

            <div class="grupo">
                <h3>Módulos Disponibles</h3>
                <div class="modulos" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:20px;">
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Horarios de Cursado</h4>
                        <p style="color:#555;font-size:0.9rem;">Asignaturas, días, horas, aulas y profesores.</p>
                        <a class="btn-guardar" href="horarios.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Calendario / Almanaque</h4>
                        <p style="color:#555;font-size:0.9rem;">Marca días hábiles de clase, feriados, exámenes y actividades.</p>
                        <a class="btn-guardar" href="eventos.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Servicios académicos (PDFs)</h4>
                        <p style="color:#555;font-size:0.9rem;">Normativa TEG, programación docente por profesor, servicio comunitario y Campus Virtual.</p>
                        <a class="btn-guardar" href="servicios-academicos.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Contenido de Departamentos</h4>
                        <p style="color:#555;font-size:0.9rem;">Jefatura, banner, asignaturas con programa sinóptico, laboratorios y planta profesoral.</p>
                        <a class="btn-guardar" href="departamentos-contenido.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Textos y Contenidos</h4>
                        <p style="color:#555;font-size:0.9rem;">Edite todos los placeholders del sitio.</p>
                        <a class="btn-guardar" href="textos.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                    <div style="background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                        <h4 style="margin-top:0;color:var(--azul-profundo);">Centro de Estudiantes</h4>
                        <p style="color:#555;font-size:0.9rem;">Textos, junta directiva, recursos, contacto y fotografías.</p>
                        <a class="btn-guardar" href="centro-estudiantes.php" style="display:inline-block;margin-top:10px;font-size:0.9rem;padding:8px 16px;">Abrir</a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function actualizarSitio() {
        if (confirm('¿Recargar el sitio público para aplicar cambios?')) {
            window.location.href = '../index.php';
        }
    }
    </script>
</body>
</html>
