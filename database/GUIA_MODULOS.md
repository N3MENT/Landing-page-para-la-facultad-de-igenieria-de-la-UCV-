# Guía: llenar las tablas de módulos a mano (Supabase)

El sitio **ya está mapeado** a estas 26 tablas (vista `public.v_modulos_contenido` +
adaptador `includes/modulos_map.php`). No hace falta tocar el código: editas en
Supabase, recargas la página y se ve el cambio.

---

## 1. Dónde y cómo editar

Entra a **Supabase → Table Editor** (icono de dos tablas en la barra izquierda),
selecciona la tabla y:

| Tipo de tabla | Acción |
|---|---|
| **Singleton** (9 tablas) | Abre la fila `id = 1` y edita las celdas. **No agregues más filas.** |
| **Lista** (17 tablas) | Botón **Insert row**. La columna `orden` decide la posición (menor = primero). Deja `activo = true`. |

Las columnas `actualizado_en` / `creado_en` se llenan solas: no las toques.

> Las 9 singleton ya tienen su fila `id = 1` creada. Si no aparece, ejecuta
> `database/supabase_modulos.sql` otra vez (es seguro, usa `IF NOT EXISTS`).

---

## 2. Regla de oro del mapeo (muy importante)

El adaptador aplica los valores de Supabase **por encima del panel admin**, pero
**solo si el valor no está vacío**. Por eso:

- ✅ Llenas `sitio.nombre_institucion` → el título del sitio cambia al instante.
- ✅ Llenas `hero.titulo` → cambia el título de la portada.
- ⚠️ Si dejas un campo **vacío**, el sitio sigue mostrando lo que haya en el
  panel admin (`config_textos`) o el placeholder `{{CLAVE}}`.
- ⚠️ Escribe texto real, **no dejes `{{NOMBRE_INSTITUCION}}`** en una celda: esos
  valores se ignoran a propósito.

Consecuencia práctica: **no borres** `config_textos` ni `registros_app`; siguen
siendo el respaldo y las credenciales del admin. Tampoco toques la tabla `users`.

---

## 3. Campos de imágenes y archivos

En producción (Vercel) **no hay disco local**, así que los campos de imagen o
archivo deben llevar una **URL pública completa**. La forma fácil:

1. **Supabase → Storage** → bucket `uploads` (público, 25 MB) → **Upload file**.
2. Copia la **Public URL**, por ejemplo:
   `https://pmmhtavkrqmtlzysklim.supabase.co/storage/v1/object/public/uploads/mi-imagen.jpg`
3. Pégala tal cual en la celda (`imagen`, `logo_isotipo_url`, `archivo`, `foto`, …).

También puedes subir desde el panel admin del sitio; ahí el archivo ya se guarda
en Supabase Storage y te devuelve la URL.

> En local, un nombre suelto (`foto.jpg`) todavía funciona si el archivo está en
> `data/<subcarpeta>/`. En Vercel usa siempre la URL completa.

---

## 4. Campos JSON (texto entre corchetes)

Cuatro columnas son `jsonb`; pega el JSON exactamente así (sin comillas
envolventes, sí entre corchetes):

**`sitio.redes`**
```json
[{"nombre":"Instagram","url":"https://instagram.com/tu-cuenta","icono":"ig"},{"nombre":"Facebook","url":"https://facebook.com/tu-pagina","icono":"fb"}]
```

**`sitio.enlaces_footer`** (los 6 primeros alimentan `ENLACE_INST_1..3` y `ENLACE_LEGAL_1..3`)
```json
[{"texto":"Inicio","url":"/","tipo":"inst"},{"texto":"Investigación","url":"/investigacion.php","tipo":"inst"},{"texto":"Centro de Estudiantes","url":"/centro-de-estudiantes.php","tipo":"inst"},{"texto":"Aviso de privacidad","url":"/privacidad.php","tipo":"legal"},{"texto":"Términos","url":"/terminos.php","tipo":"legal"},{"texto":"Biblioteca","url":"/biblioteca.php","tipo":"legal"}]
```

**`centro_estudiantes.nav`**
```json
[{"texto":"Servicios","enlace":"#servicios"},{"texto":"Junta directiva","enlace":"#junta"},{"texto":"Recursos","enlace":"#recursos"},{"texto":"Contacto","enlace":"#contacto"}]
```

**`centro_estudiantes.cta`**
```json
[{"texto":"Escríbenos","enlace":"mailto:centro@ucv.ve"},{"texto":"Ver recursos","enlace":"#recursos"}]
```

**`ce_servicios.items`** es `text[]`: en el Table Editor puedes pegar
`{"Ayuda académica","Tutorías","Préstamos"}` o usar el editor de arreglos.

---

## 5. Inventario: qué tabla llena qué parte del sitio

### Páginas / bloques de una sola fila (`id = 1`)

| Tabla | Dónde se ve | Campos clave |
|---|---|---|
| `sitio` | Header, logos, CTAs y footer de **todas** las páginas | `nombre_institucion`, `ano_fundacion`, `lema_facultad`, `logo_*`, `cta_*`, `direccion`, `telefono`, `copyright`, `redes`, `enlaces_footer`, `departamentos_titulo`, `areas_titulo`, `cta_mas_noticias`, `biblioteca_titulo`, `biblioteca_nota` |
| `hero` | Portada (`index.php`) | `video_url`, `poster_url`, `imagen_url`, `titulo`, `subtitulo` |
| `manifiesto` | Bloque manifiesto de la landing | `linea_1`, `linea_2`, `texto`, `cta` |
| `mvv` | Misión, Visión y Valores | `mision`, `vision`, `valores` |
| `cita_destacada` | Bloque de cita en la landing | `cita`, `autor`, `enlace` |
| `entorno` | Banner final + formulario de contacto | `titular`, `texto`, `cta` |
| `investigacion` | Página `investigacion.php` (todos los textos) | `eyebrow`, `titulo`, `intro`, `direccion_*`, `mv_*`, `mision_*`, `vision_*`, `lineas_*`, `politicas_*`, `objetivos_titulo` |
| `centro_estudiantes` | Página `centro-de-estudiantes.php` | `eyebrow`, `titulo`, `intro`, `servicios_*`, `junta_*`, `recursos_*`, `contacto_*`, `correo`, `horario_atencion`, `ubicacion`, `nav`, `cta` |
| `perfil_persona` | Página `perfil_completo.php` | `nombre`, `biografia`, `foto`, `bibliografia_archivo` |

### Tablas lista (una fila por elemento)

| Tabla | Dónde se ve | Campos clave | Regla especial |
|---|---|---|---|
| `departamentos` | Grilla 3x2 de la landing | `orden`, `nombre`, `imagen` | Solo se muestran **6** (orden 1..6) |
| `noticias` | Editorial de la landing | `titulo`, `categoria`, `fecha`, `resumen`, `imagen`, `destacada`, `orden` | **1 fila con `destacada = true`** = noticia líder; las otras 3 con `false` = secundarias |
| `galeria_resenas` | Carrusel "Reseña" | `orden`, `imagen`, `nombre`, `resena` | Se muestran **3** |
| `perfiles_destacados` | Collage de la landing | `orden`, `imagen` | Se muestran **3** |
| `areas_busqueda` | Buscador de programas | `orden`, `nombre` | Se unen con una barra vertical como separador en el buscador |
| `carreras` | Pestaña "Ficha de Carrera" + listado | `nombre`, `titulo_otorgado`, `codigo_oficial`, `duracion_trimestres`, `modalidad`, `creditos`, `plan_estudios`, `requisitos`, `pensum_archivo`, `orden` | La **primera** fila por `orden` llena la ficha; todas alimentan el combo de carreras |
| `horarios` | Pestaña "Visor de Horarios" | `programa`, `trimestre`, `asignatura`, `dias`, `hora_inicio`, `hora_fin`, `aula`, `profesor` | `programa` y `trimestre` deben coincidir con los nombres de carrera/trimestre |
| `eventos` | Pestaña "Almanaque de Eventos" | `titulo`, `categoria`, `fecha_inicio`, `fecha_fin`, `horario`, `lugar`, `descripcion` | Orden por `fecha_inicio` |
| `precios` | Pestaña de matrículas | `programa`, `trimestre`, `matricula`, `cuota`, `moneda`, `descuento`, `vigencia` | Igual que horarios |
| `faq` | Preguntas frecuentes | `orden`, `pregunta`, `respuesta` | — |
| `investigacion_lineas` | Investigación → Líneas | `orden`, `titulo`, `texto` | Se muestran **3** |
| `investigacion_objetivos` | Investigación → Objetivos | `orden`, `texto` | Se muestran **4** |
| `ce_servicios` | CE → Servicios | `orden`, `titulo`, `texto`, `items` | Se muestran **3** |
| `ce_junta_miembros` | CE → Junta directiva | `orden`, `cargo`, `nombre`, `periodo`, `iniciales`, `foto` | Se muestran **6** |
| `ce_recursos` | CE → Recursos | `orden`, `tipo`, `titulo`, `texto`, `enlace`, `enlace_texto` | Se muestran **4** |
| `biblioteca_libros` | Página `biblioteca.php` | `orden`, `titulo`, `autor`, `archivo`, `descripcion` | `archivo` = URL pública del PDF; se pintan **todos** los activos |
| `mensajes_contacto` | Bandeja de formularios + CSV del admin | `tipo`, `nombre`, `email`, `asunto`, `mensaje`, ... | **No llenar a mano**: lo escriben los formularios. Solo lectura. |

---

## 6. Orden recomendado para empezar

1. `sitio` → `nombre_institucion` (aquí corriges el título que hoy dice
   "Escuela de Inginieria Mecanica"), `ano_fundacion`, `lema_facultad`, logos,
   `direccion`, `telefono`, `redes`, `enlaces_footer`.
2. `hero` → `titulo`, `subtitulo`, `imagen_url` o `video_url`.
3. `mvv` → `mision`, `vision`, `valores`.
4. `departamentos` → 6 filas con `orden` 1..6.
5. `noticias` → 1 destacada + 3 secundarias.
6. `carreras` → las carreras reales; luego `horarios`, `precios` y `eventos`.
7. `investigacion` + sus listas, `centro_estudiantes` + sus listas.
8. `biblioteca_libros`, `perfil_persona`, `galeria_resenas`, `perfiles_destacados`.

Recarga la página (las páginas envían `Cache-Control: no-store`). El cambio es
inmediato: cada petición lee la vista una sola vez.

---

## 7. Verificación

- **SQL**: `database/verificar_modulos.sql` en **SQL Editor → Run**.
  Debe mostrar 26 tablas, `RLS activo = true`, y 9 singleton con 1 fila.
- **Vista**: en SQL Editor,
  `select * from public.v_modulos_contenido limit 1;`
  ahí ves exactamente qué valor recibe el sitio para cada placeholder.
- **Web**: abre `https://facultad-ingenieria-ucv.vercel.app/api/health.php`
  → debe decir `"persistence":"supabase"`.

---

## 8. Seguridad

El esquema tiene **RLS activo sin políticas públicas**: nadie anónimo puede leer
o escribir estas tablas; solo el servidor con la clave de servicio y tú desde el
dashboard. La clave vive en Vercel (`SUPABASE_URL`, `SUPABASE_SECRET_KEY`) y en
`.env` local (ignorado por Git). **No la pegues en el repo ni en el chat.**
