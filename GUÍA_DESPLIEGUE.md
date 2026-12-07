# Guía de Despliegue - Facultad de Ingeniería

## 1. Estructura de carpetas y función de cada módulo

```
/raiz-del-proyecto/
├── config/
│   └── config.php          # Credenciales, constantes y placeholders vacíos ($CONTENIDO, $CARRERAS, $TRIMESTRES)
├── includes/
│   ├── storage.php         # Capa de almacenamiento abstracta (archivos JSON/serialize con flock)
│   ├── functions.php       # Funciones auxiliares (escape, CSRF, IP, sesión admin)
│   ├── header.php          # Cabecera: barra identidad, hero, dock nav, drawers
│   ├── footer.php          # Pie: banner entorno, footer institucional, cierre de HTML
│   ├── hero.php            # Reutilizable del módulo Hero
│   ├── manifiesto.php      # Módulo 3: Manifiesto / propuesta de valor
│   ├── grilla.php          # Módulo 4: Grilla 2x2 de acceso rápido
│   ├── noticias.php        # Módulo 5: Editorial de noticias
│   ├── galeria.php         # Módulo 6: Franja visual comunidad + redes
│   ├── perfiles.php        # Módulo 7: Collage de perfiles / testimonios
│   ├── buscador.php        # Módulo 8: Buscador de programas y áreas
│   ├── programas.php       # Módulo 9: Catálogo, precios, horarios, eventos, FAQ
│   ├── faq.php             # Reutilizable del módulo FAQ
│   └── entorno.php         # Módulo 10: Banner de entorno
├── data/
│   ├── .htaccess           # Deniega acceso directo a archivos de datos
│   └── index.php           # Evita listado de directorio
├── admin/
│   ├── login.php           # Pantalla de autenticación docente
│   ├── index.php           # Dashboard del panel docente
│   ├── logout.php          # Cierre de sesión
│   ├── precios.php         # CRUD: Precios Trimestrales
│   ├── horarios.php        # CRUD: Horarios de Cursado
│   ├── eventos.php         # CRUD: Almanaque de Eventos
│   ├── textos.php          # CRUD: Textos generales, carreras, noticias, FAQs
│   ├── aspirantes.php      # Listado de aspirantes (solo lectura)
│   └── aspirantes_csv.php  # Exportación a CSV de aspirantes
├── assets/
│   ├── css/
│   │   └── style.css       # Estilos de toda la landing y panel
│   └── js/
│       └── main.js         # JavaScript ES5 (drawers, scroll, video toggle, FAQ)
├── index.php               # Landing page principal
├── inscripcion.php         # Formulario de preinscripción con validación y guardado
├── prueba_php.php          # Archivo de prueba de soporte PHP (1 minuto)
├── .htaccess               # Protección básica del sitio
└── GUÍA_DESPLIEGUE.md      # Este archivo
```

## 2. Subir el proyecto por FTP (servidor 2000-2010)

1. Conéctese al servidor mediante un cliente FTP (FileZilla, WinSCP, etc.).
2. Copie TODA la carpeta del proyecto al directorio público del servidor (ej. `public_html`, `www` o `htdocs`).
3. Asegúrese de que `/data/` tenga permisos de escritura para el usuario del servidor web:
   - En servidores Apache/Linux: `chmod 777 data/` o `chmod 707 data/` según configuración del host.
   - El servidor debe poder crear y modificar archivos `.json` dentro de `/data/`.
4. Verifique que `/data/.htaccess` esté presente para bloquear acceso directo a los JSON.
5. No es necesario instalar Node.js, Composer, npm ni ningún gestor de paquetes.

## 3. Verificar soporte de PHP en 1 minuto

1. Suba el archivo `prueba_php.php` al servidor.
2. Abra en el navegador: `http://su-dominio.com/prueba_php.php`
3. Si ve "SÍ soporta PHP", el sitio funcionará. Puede borrar `prueba_php.php` después de verificar.
4. Si el servidor **no soporta PHP** (solo HTML estático o ASP):
   - La landing se verá sin contenido dinámico (placeholders sin remplazar).
   - El formulario de inscripción y el panel docente NO funcionarán.
   - Solución: contrate un plan de hosting con PHP 5.2+ o migre a un servidor que lo soporte.

## 4. Rellenar el contenido final (paso a paso)

### Opción A: Desde el Panel Docente (recomendado)

1. Abra `http://su-dominio.com/admin/login.php`.
2. Ingrese con las credenciales iniciales definidas en `config/config.php`:
   - Usuario: `admin`
   - Contraseña: `cambiar_esta_clave_123`
3. **IMPORTANTE:** Cambie `ADMIN_USER` y `ADMIN_PASS` en `config/config.php` antes de usar en producción.
4. Use los módulos del panel para rellenar:
   - **Textos, Carreras, Noticias, FAQs:** Todos los `{{PLACEHOLDERS}}` de la landing.
   - **Precios Trimestrales:** Programa, trimestre, matrícula, cuota, moneda, descuento, vigencia.
   - **Horarios de Cursado:** Programa, trimestre, asignatura, días, horas, aula, profesor.
   - **Almanaque de Eventos:** Título, categoría, fechas, horario, lugar, descripción.
   - **Aspirantes Registrados:** Ver inscripciones recibidas y exportar a CSV.

### Opción B: Editando archivos de datos directamente

Los datos se guardan en `/data/` como archivos JSON:
- `config_textos.json` - Textos y placeholders de la landing
- `config_carreras.json` - Lista de carreras para selects
- `config_trimestres.json` - Trimestres activos
- `precios.json` - Tabla de precios
- `horarios.json` - Tabla de horarios
- `eventos.json` - Calendario de eventos
- `inscripciones.json` - Registro de aspirantes

Edite estos archivos con cualquier editor de texto si prefiere no usar el panel.

## 5. Requisitos del servidor

- **PHP:** 5.2 o 5.3 (compatible también con versiones posteriores)
- **Extensiones recomendadas (no obligatorias):** JSON, sesiones, fileinfo
- **Servidor web:** Apache 2.0/2.2 o IIS 6/7
- **Base de datos:** No requerida por defecto (almacenamiento en archivos locales)
- **Opcional:** MySQL 5.0/5.1 (interfaz preparada en `includes/storage.php`, comentada)

## 6. Notas de compatibilidad

- JavaScript es ES5 estricto: no usa `let`, `const`, arrow functions, `fetch`, template literas ni módulos ES6.
- CSS usa fallbacks tradicionales para navegadores antiguos.
- No hay dependencias externas ni CDNs: todo es local (`assets/css`, `assets/js`).