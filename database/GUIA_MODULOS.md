# Guía rápida: revisar las tablas de módulos en Supabase

Ejecuta `database/supabase_modulos.sql` **una vez** en:
**Supabase → SQL Editor → New query → Run** (o lo ejecuto yo con el PAT).

Luego verifica con `database/verificar_modulos.sql`: debe listar **26 tablas**, todas con `RLS activo = true`, y las 9 tablas "singleton" con **1 fila**.

---

## Dónde verlas

**Supabase → Table Editor** (icono de dos tablas en la barra izquierda) → selecciona la tabla.

- Tablas **singleton**: edita directamente la fila `id = 1`. No agregues más filas.
- Tablas **lista**: usa **Insert row**. La columna `orden` controla la posición (menor = primero).
- Todas tienen `actualizado_en` (o `creado_en` en mensajes) que se llena sola.

---

## Inventario por sección del sitio

| Sección / página del sitio | Tabla(s) en Supabase | Tipo |
|---|---|---|
| Identidad (header, logos, CTAs, footer) | `sitio` | 1 fila |
| Hero / portada | `hero` | 1 fila |
| Manifiesto (landing) | `manifiesto` | 1 fila |
| Misión / Visión / Valores | `mvv` | 1 fila |
| Departamentos (grilla 3x2) | `departamentos` | lista |
| Noticias (destacada + secundarias) | `noticias` | lista |
| Galería / reseñas (carrusel) | `galeria_resenas` | lista |
| Perfiles destacados (collage) | `perfiles_destacados` | lista |
| Cita destacada | `cita_destacada` | 1 fila |
| Buscador / áreas | `areas_busqueda` | lista |
| Catálogo de carreras | `carreras` | lista |
| Visor de horarios | `horarios` | lista |
| Almanaque de eventos | `eventos` | lista |
| Precios / matrículas | `precios` | lista |
| Banner Entorno / Contacto | `entorno` | 1 fila |
| FAQ | `faq` | lista |
| Investigación (textos generales) | `investigacion` | 1 fila |
| Investigación → Líneas | `investigacion_lineas` | lista |
| Investigación → Objetivos | `investigacion_objetivos` | lista |
| Centro de Estudiantes (textos/contacto) | `centro_estudiantes` | 1 fila |
| Centro de Estudiantes → Servicios | `ce_servicios` | lista |
| Centro de Estudiantes → Junta | `ce_junta_miembros` | lista |
| Centro de Estudiantes → Recursos | `ce_recursos` | lista |
| Biblioteca (libros) | `biblioteca_libros` | lista |
| Perfil completo (biografía) | `perfil_persona` | 1 fila |
| Formularios / bandeja de mensajes | `mensajes_contacto` | lista |

---

## Puntos importantes

1. **El sitio hoy sigue leyendo** `config_textos` y `registros_app`. Estas tablas nuevas son el esquema organizado; cuando me pases la información del landing las conectaremos/migraremos.
2. **Seguridad**: RLS está activo sin políticas públicas. Nadie anónimo puede leerlas; solo el servidor con la clave de servicio y tú desde el dashboard.
3. **No borres** `config_textos` ni `registros_app`: contienen el contenido actual y las credenciales del admin.
4. Si vuelves a ejecutar el SQL, no pasa nada: usa `CREATE TABLE IF NOT EXISTS` e `INSERT ... ON CONFLICT DO NOTHING`.
