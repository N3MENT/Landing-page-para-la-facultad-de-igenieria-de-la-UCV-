# ENTORNO DE PRUEBA - Facultad de Ingeniería

Este documento guía al siguiente programador para levantar un entorno de prueba local, verificar que todo funcione y preparar la migración a base de datos.

---

## 1. Requisitos del entorno de prueba

| Componente | Versión mínima | Notas |
|------------|---------------|-------|
| PHP | 5.2 o 5.3 | También funciona en 7.x/8.x pero probar en 5.2/5.3 |
| Servidor web | Apache 2.0/2.2 o IIS 6/7 | O PHP embebido para pruebas rápidas |
| Extensiones | JSON, sesiones, file_put_contents | JSON es opcional (hay fallback) |
| Base de datos | No requerida | Por defecto usa archivos JSON en `/data/` |

---

## 2. Opción A: Servidor PHP embebido (más rápido, para pruebas locales)

Si tiene PHP instalado en su máquina, puede usar el servidor embebido sin instalar Apache:

### Windows (PowerShell)
```powershell
# Ir a la carpeta del proyecto
cd "C:\Users\diego\OneDrive\Desktop\pagina para la facultad de ingenieria de la UCV"

# Levantar servidor en el puerto 8000
php -S localhost:8000

# Abrir en el navegador
start http://localhost:8000/prueba_php.php
```

### Linux / macOS
```bash
cd /ruta/al/proyecto
php -S localhost:8000
# Abrir http://localhost:8000/prueba_php.php
```

### Qué verificar en el navegador

1. **`http://localhost:8000/prueba_php.php`** - Debe mostrar "SÍ soporta PHP" y la versión
2. **`http://localhost:8000/diagnostico_servidor.php`** - Debe mostrar todos los checks en verde
3. **`http://localhost:8000/index.php`** - Landing page con placeholders vacíos ({{...}})
4. **`http://localhost:8000/inscripcion.php`** - Formulario de preinscripción
5. **`http://localhost:8000/admin/login.php`** - Panel docente (usuario: `admin`, clave: `cambiar_esta_clave_123`)

---

## 3. Opción B: Apache + PHP (entorno más cercano a producción)

1. Instalar XAMPP, WAMP o similar con PHP 5.2/5.3
2. Copiar la carpeta del proyecto a `htdocs/` o `www/`
3. Asignar permisos de escritura a `/data/`:
   - Linux: `chmod 777 data/` o `chmod 707 data/`
   - Windows: clic derecho → Propiedades → Seguridad → otorgar escritura al usuario del servidor web
4. Abrir `http://localhost/nombre-carpeta/prueba_php.php`

---

## 4. Checklist de verificación funcional

Antes de pasar el proyecto al siguiente programador (base de datos), verificar cada punto:

### Landing page pública
- [ ] Barra superior muestra `{{NOMBRE_INSTITUCION}} | {{ANO_FUNDACION}} | {{SIGLA_O_EMBLEMA}} | {{LEMA_FACULTAD}}`
- [ ] Hero muestra video con poster y velo oscuro
- [ ] Botón Pausar/Reanudar video funciona
- [ ] Botón flotante ☰ aparece al hacer scroll y abre el drawer
- [ ] 3 botones CTA blancos funcionan (Inscripción, Contacto, Ver Programas)
- [ ] Manifiesto muestra dos líneas y botón delineado
- [ ] Grilla 2×2 muestra 4 pilares con divisorias en cruz
- [ ] Noticias: 1 tarjeta líder + 3 tarjetas secundarias + botón "Más noticias"
- [ ] Galería: 3 bloques fotográficos + 4 enlaces de redes sociales
- [ ] Perfiles: collage asimétrico con anillo azul y tarjeta de cita
- [ ] Buscador: input + botón, filtra o redirige
- [ ] Programas: 4 pestañas (Catálogo, Precios, Horarios, Eventos) cambian al hacer clic
- [ ] Precios: tabla leída desde `/data/precios.json` (vacía inicialmente)
- [ ] Horarios: tabla con filtro por carrera/trimestre/turno
- [ ] Eventos: tabla cronológica leída desde `/data/eventos.json`
- [ ] FAQ: acordeón desplegable funciona
- [ ] Banner de entorno y footer con 2 bloques (izquierda/derecha)
- [ ] Enlace "Acceso Docente" en footer funciona

### Formulario de inscripción (`inscripcion.php`)
- [ ] Todos los 14 campos aparecen con sus etiquetas
- [ ] Select de tipo documento: DNI / Cédula / Pasaporte / Otro
- [ ] Select de programa carga desde configuración
- [ ] Select de trimestre carga desde configuración
- [ ] Validación frontend: campos obligatorios marcados con *
- [ ] Validación backend: errores mostrados si faltan campos
- [ ] Honeypot oculto (campo `sitio_web`) presente
- [ ] Token CSRF incluido en el formulario
- [ ] Al enviar con éxito: muestra número de solicitud (SOL-YYYYMMDD-XXXXXX)
- [ ] Datos guardados en `/data/inscripciones.json` con fecha, hora e IP

### Panel docente (`admin/`)
- [ ] Login con usuario `admin` y clave `cambiar_esta_clave_123`
- [ ] Dashboard muestra 5 módulos disponibles
- [ ] Cerrar sesión funciona
- [ ] Precios: Crear, Editar, Eliminar funcionan (datos en `/data/precios.json`)
- [ ] Horarios: Crear, Editar, Eliminar funcionan (datos en `/data/horarios.json`)
- [ ] Eventos: Crear, Editar, Eliminar funcionan (datos en `/data/eventos.json`)
- [ ] Textos: edita todos los placeholders, guarda en `/data/config_textos.json`
- [ ] Textos: carreras y trimestres se editan uno por línea
- [ ] Textos: FAQ se puede agregar/editar
- [ ] Aspirantes: tabla de solo lectura con todas las inscripciones
- [ ] Aspirantes: botón "Exportar a CSV" descarga archivo `.csv`
- [ ] Cambios en Textos se reflejan en la landing pública al recargar

### Seguridad
- [ ] `/data/` no es accesible directamente por navegador (403 Forbidden)
- [ ] `/data/index.php` evita listado de directorios
- [ ] Panel docente requiere login (acceso directo a `precios.php` redirige a `login.php`)
- [ ] Enlaces de eliminar incluyen token CSRF
- [ ] Sesión del panel expira por inactividad (SESSION_TTL)

---

## 5. Preparación para migración a MySQL (siguiente programador)

El archivo `includes/storage.php` tiene una interfaz preparada para MySQL 5.0/5.1, comentada:

```php
// Interfaz preparada para MySQL 5.0/5.1 (descomentar y configurar para activar)
/*
public static function mysqlConnect() {
    $conn = @mysql_connect('localhost', 'usuario', 'clave');
    if (!$conn) return false;
    @mysql_select_db('facultad_db', $conn);
    return $conn;
}
*/
```

Para migrar a MySQL, el siguiente programador debe:
1. Descomentar la función `mysqlConnect()` en `includes/storage.php`
2. Crear las tablas correspondientes en MySQL 5.0/5.1
3. Modificar los métodos `read()`, `write()`, `append()`, `delete()`, `update()` para usar `mysql_query()` en lugar de archivos JSON
4. Mantener la misma interfaz para que el resto del código no requiera cambios

---

## 6. Archivos de prueba incluidos

| Archivo | Propósito |
|---------|-----------|
| `prueba_php.php` | Verificación rápida de soporte PHP (1 minuto) |
| `diagnostico_servidor.php` | Diagnóstico completo del servidor de destino |
| `test_validar.php` | Validador estático de compatibilidad PHP 5.2/5.3 y JS ES5 |
| `GUÍA_DESPLIEGUE.md` | Guía de despliegue por FTP en servidor legacy |

---

## 7. Si algo no funciona

| Síntoma | Posible causa | Solución |
|---------|--------------|----------|
| Página en blanco | Error de PHP | Revisar `error_log` del servidor o activar `display_errors` |
| Placeholders {{...}} no se reemplazan | `/data/config_textos.json` no existe | Usar Panel Docente → Textos y guardar |
| Inscripción no guarda | `/data/` sin permisos de escritura | `chmod 777 data/` |
| Panel docente redirige a login | Sesión expirada o cookies desactivadas | Verificar `session.save_path` en php.ini |
| CSV no se descarga | Cabeceras ya enviadas | Verificar que no haya espacios antes de `<?php` |

---

## 8. Contacto y entrega

El proyecto está listo para el siguiente programador. Todos los módulos CRUD del panel docente operan sobre archivos JSON en `/data/`. La capa de almacenamiento en `includes/storage.php` está diseñada para conmutar a MySQL 5.0/5.1 sin tocar el resto del código.