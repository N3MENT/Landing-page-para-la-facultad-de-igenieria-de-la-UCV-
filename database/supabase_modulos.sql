-- ============================================================================
-- ESQUEMA DE MÓDULOS — Facultad de Ingeniería UCV  (Supabase / Postgres)
-- ============================================================================
-- Crea UNA TABLA POR SECCIÓN / PESTAÑA / MÓDULO / PÁGINA del sitio.
-- Ejecutar UNA VEZ en: Supabase → SQL Editor → New query → Run.
--
-- Convenciones:
--   * Tablas "singleton"  -> llevan exactamente UNA fila (id = 1).
--   * Tablas "lista"      -> muchas filas (id automático), con `orden` para ordenar.
--   * RLS activado sin políticas -> solo el servidor (service_role) y tú desde
--     el Table Editor del dashboard pueden leer/escribir. Nadie anónimo.
--   * NO borra nada: usa CREATE TABLE IF NOT EXISTS (seguro re-ejecutar).
--
-- Las tablas base `config_textos` y `registros_app` NO se tocan: siguen siendo
-- el respaldo/legacy. Estas nuevas son la fuente principal: la vista
-- `v_modulos_contenido` (ver supabase_modulos_map.sql) las expone al sitio.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. IDENTIDAD DEL SITIO  (header, logos, CTAs, contacto, footer)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.sitio (
    id                  smallint primary key default 1 check (id = 1),
    nombre_institucion  text not null default '',
    ano_fundacion       text not null default '',
    sigla_o_emblema     text not null default '',
    lema_facultad       text not null default '',
    logo_isotipo_url    text not null default '',
    logo_escuela_url    text not null default '',
    logos_otros_url     text not null default '',
    cta_inscripcion     text not null default '',
    cta_contacto_visita text not null default '',
    cta_ver_programas   text not null default '',
    etiqueta_descubrir  text not null default '',
    direccion           text not null default '',
    telefono            text not null default '',
    copyright           text not null default '',
    redes               jsonb not null default '[]'::jsonb,   -- [{nombre,url,icono}]
    enlaces_footer      jsonb not null default '[]'::jsonb,   -- [{texto,url,tipo}]
    actualizado_en      timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 2. HERO  (portada principal)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.hero (
    id            smallint primary key default 1 check (id = 1),
    video_url     text not null default '',
    poster_url    text not null default '',
    imagen_url    text not null default '',
    titulo        text not null default '',
    subtitulo     text not null default '',
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 3. MANIFIESTO  (propuesta de valor)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.manifiesto (
    id            smallint primary key default 1 check (id = 1),
    linea_1       text not null default '',
    linea_2       text not null default '',
    texto         text not null default '',
    cta           text not null default '',
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 4. MISIÓN / VISIÓN / VALORES  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.mvv (
    id            smallint primary key default 1 check (id = 1),
    mision        text not null default '',
    vision        text not null default '',
    valores       text not null default '',
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 5. DEPARTAMENTOS  (grilla 3x2 de la landing)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.departamentos (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    nombre        text not null default '',
    imagen        text not null default '',
    descripcion   text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);
create index if not exists departamentos_orden_idx on public.departamentos (orden);

-- ----------------------------------------------------------------------------
-- 6. NOTICIAS  (editorial: líder + secundarias)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.noticias (
    id            bigint generated always as identity primary key,
    titulo        text not null default '',
    categoria     text not null default '',
    fecha         date,
    resumen       text not null default '',
    imagen        text not null default '',
    destacada     boolean not null default false,   -- true = noticia líder
    orden         int not null default 0,
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);
create index if not exists noticias_orden_idx on public.noticias (orden);

-- ----------------------------------------------------------------------------
-- 7. GALERÍA / RESEÑAS  (carrusel de la landing)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.galeria_resenas (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    nombre        text not null default '',
    resena        text not null default '',
    imagen        text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);
create index if not exists galeria_orden_idx on public.galeria_resenas (orden);

-- ----------------------------------------------------------------------------
-- 8. PERFILES DESTACADOS  (collage de imágenes)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.perfiles_destacados (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    imagen        text not null default '',
    texto_alt     text not null default '',
    enlace        text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 9. CITA DESTACADA  (bloque de cita con autor)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.cita_destacada (
    id            smallint primary key default 1 check (id = 1),
    cita          text not null default '',
    autor         text not null default '',
    enlace        text not null default '',
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 10. ÁREAS DEL BUSCADOR  (lista de áreas/nociones buscables)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.areas_busqueda (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    nombre        text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 11. CARRERAS / FICHA DE CARRERA  (pestaña "Catálogo")  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.carreras (
    id                   bigint generated always as identity primary key,
    nombre               text not null default '',
    titulo_otorgado      text not null default '',
    codigo_oficial       text not null default '',
    duracion_trimestres  text not null default '',
    modalidad            text not null default '',
    creditos             text not null default '',
    plan_estudios        text not null default '',
    requisitos           text not null default '',
    pensum_archivo       text not null default '',
    orden                int not null default 0,
    activo               boolean not null default true,
    actualizado_en       timestamptz not null default now()
);
create index if not exists carreras_orden_idx on public.carreras (orden);

-- ----------------------------------------------------------------------------
-- 12. HORARIOS  (pestaña "Visor de Horarios")  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.horarios (
    id            bigint generated always as identity primary key,
    programa      text not null default '',
    trimestre     text not null default '',
    asignatura    text not null default '',
    dias          text not null default '',     -- "Lunes, Martes"
    hora_inicio   text not null default '',
    hora_fin      text not null default '',
    aula          text not null default '',
    profesor      text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);
create index if not exists horarios_programa_idx on public.horarios (programa);

-- ----------------------------------------------------------------------------
-- 13. EVENTOS  (pestaña "Almanaque de Eventos")  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.eventos (
    id            bigint generated always as identity primary key,
    titulo        text not null default '',
    categoria     text not null default '',
    fecha_inicio  date,
    fecha_fin     date,
    horario       text not null default '',
    lugar         text not null default '',
    descripcion   text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);
create index if not exists eventos_fecha_idx on public.eventos (fecha_inicio);

-- ----------------------------------------------------------------------------
-- 14. PRECIOS  (matrículas y cuotas por programa/trimestre)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.precios (
    id            bigint generated always as identity primary key,
    programa      text not null default '',
    trimestre     text not null default '',
    matricula     text not null default '',
    cuota         text not null default '',
    moneda        text not null default '',
    descuento     text not null default '',
    vigencia      text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 15. ENTORNO  (banner "Entorno / Contacto")  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.entorno (
    id            smallint primary key default 1 check (id = 1),
    titular       text not null default '',
    texto         text not null default '',
    cta           text not null default '',
    imagen        text not null default '',
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 16. FAQ  (preguntas frecuentes)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.faq (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    pregunta      text not null default '',
    respuesta     text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 17. INVESTIGACIÓN  (textos generales de la página)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.investigacion (
    id                    smallint primary key default 1 check (id = 1),
    eyebrow               text not null default '',
    titulo                text not null default '',
    intro                 text not null default '',
    direccion_titulo      text not null default '',
    direccion_subtitulo   text not null default '',
    direccion_lead_titulo text not null default '',
    direccion_lead        text not null default '',
    direccion_texto_1     text not null default '',
    direccion_texto_2     text not null default '',
    mv_titulo             text not null default '',
    mv_subtitulo          text not null default '',
    mision_titulo         text not null default '',
    mision_texto          text not null default '',
    vision_titulo         text not null default '',
    vision_texto          text not null default '',
    lineas_titulo         text not null default '',
    lineas_intro          text not null default '',
    politicas_titulo      text not null default '',
    politicas_subtitulo   text not null default '',
    politicas_texto       text not null default '',
    objetivos_titulo      text not null default '',
    actualizado_en        timestamptz not null default now()
);

-- 17b. Líneas de investigación  [lista]
create table if not exists public.investigacion_lineas (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    titulo        text not null default '',
    texto         text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- 17c. Objetivos de las políticas  [lista]
create table if not exists public.investigacion_objetivos (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    texto         text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 18. CENTRO DE ESTUDIANTES  (textos generales + contacto)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.centro_estudiantes (
    id                   smallint primary key default 1 check (id = 1),
    eyebrow              text not null default '',
    titulo               text not null default '',
    intro                text not null default '',
    servicios_titulo     text not null default '',
    servicios_subtitulo  text not null default '',
    junta_titulo         text not null default '',
    junta_subtitulo      text not null default '',
    junta_nota           text not null default '',
    recursos_titulo      text not null default '',
    recursos_subtitulo   text not null default '',
    contacto_titulo      text not null default '',
    contacto_subtitulo   text not null default '',
    correo               text not null default '',
    horario_atencion     text not null default '',
    ubicacion            text not null default '',
    nav                  jsonb not null default '[]'::jsonb,  -- [{texto,enlace}]
    cta                  jsonb not null default '[]'::jsonb,  -- [{texto,enlace}]
    actualizado_en       timestamptz not null default now()
);

-- 18b. Servicios del CE  [lista]
create table if not exists public.ce_servicios (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    titulo        text not null default '',
    texto         text not null default '',
    items         text[] not null default '{}',   -- viñetas
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- 18c. Junta directiva (miembros)  [lista]
create table if not exists public.ce_junta_miembros (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    cargo         text not null default '',
    nombre        text not null default '',
    periodo       text not null default '',
    iniciales     text not null default '',
    foto          text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- 18d. Recursos y anuncios del CE  [lista]
create table if not exists public.ce_recursos (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    tipo          text not null default '',
    titulo        text not null default '',
    texto         text not null default '',
    enlace        text not null default '',
    enlace_texto  text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 19. BIBLIOTECA  (libros disponibles)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.biblioteca_libros (
    id            bigint generated always as identity primary key,
    orden         int not null default 0,
    titulo        text not null default '',
    autor         text not null default '',
    archivo       text not null default '',   -- URL o data/libros/...
    descripcion   text not null default '',
    activo        boolean not null default true,
    actualizado_en timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 20. PERFIL COMPLETO  (persona + biografía + bibliografía)  [singleton]
-- ----------------------------------------------------------------------------
create table if not exists public.perfil_persona (
    id                  smallint primary key default 1 check (id = 1),
    nombre              text not null default '',
    biografia           text not null default '',
    foto                text not null default '',
    bibliografia_archivo text not null default '',
    actualizado_en      timestamptz not null default now()
);

-- ----------------------------------------------------------------------------
-- 21. MENSAJES / CONTACTOS / ASPIRANTES  (bandeja de formularios)  [lista]
-- ----------------------------------------------------------------------------
create table if not exists public.mensajes_contacto (
    id            bigint generated always as identity primary key,
    tipo          text not null default 'contacto-general',  -- contacto-general | centro-estudiantes | aspirante
    nombre        text not null default '',
    email         text not null default '',
    telefono      text not null default '',
    carrera       text not null default '',
    asunto        text not null default '',
    mensaje       text not null default '',
    ip            text not null default '',
    leido         boolean not null default false,
    creado_en     timestamptz not null default now()
);
create index if not exists mensajes_tipo_idx on public.mensajes_contacto (tipo);
create index if not exists mensajes_creado_idx on public.mensajes_contacto (creado_en desc);

-- ============================================================================
-- FILAS INICIALES (solo tablas singleton). Así abres la tabla en el Table
-- Editor y ya hay una fila id=1 lista para editar, sin tener que crearla.
-- ON CONFLICT DO NOTHING -> seguro re-ejecutar el script.
-- ============================================================================
insert into public.sitio (id) values (1) on conflict (id) do nothing;
insert into public.hero (id) values (1) on conflict (id) do nothing;
insert into public.manifiesto (id) values (1) on conflict (id) do nothing;
insert into public.mvv (id) values (1) on conflict (id) do nothing;
insert into public.cita_destacada (id) values (1) on conflict (id) do nothing;
insert into public.entorno (id) values (1) on conflict (id) do nothing;
insert into public.investigacion (id) values (1) on conflict (id) do nothing;
insert into public.centro_estudiantes (id) values (1) on conflict (id) do nothing;
insert into public.perfil_persona (id) values (1) on conflict (id) do nothing;

-- Comentarios para que cada tabla se entienda desde el dashboard de Supabase
comment on table public.sitio is 'Identidad del sitio: nombre, logos, CTAs, contacto y footer (1 fila).';
comment on table public.hero is 'Portada principal: video, poster, imagen, título y subtítulo (1 fila).';
comment on table public.manifiesto is 'Propuesta de valor / manifiesto de la landing (1 fila).';
comment on table public.mvv is 'Misión, visión y valores (1 fila).';
comment on table public.departamentos is 'Grilla 3x2 de departamentos de la landing (muchas filas, columna orden).';
comment on table public.noticias is 'Noticias editoriales: destacada + secundarias (muchas filas).';
comment on table public.galeria_resenas is 'Carrusel de reseñas/galería (muchas filas).';
comment on table public.perfiles_destacados is 'Collage de perfiles destacados (muchas filas).';
comment on table public.cita_destacada is 'Cita destacada con autor (1 fila).';
comment on table public.areas_busqueda is 'Áreas/nociones del buscador (muchas filas).';
comment on table public.carreras is 'Fichas de carrera del catálogo (muchas filas).';
comment on table public.horarios is 'Visor de horarios por programa/trimestre (muchas filas).';
comment on table public.eventos is 'Almanaque de eventos (muchas filas).';
comment on table public.precios is 'Matrículas y cuotas por programa/trimestre (muchas filas).';
comment on table public.entorno is 'Banner de entorno / contacto (1 fila).';
comment on table public.faq is 'Preguntas frecuentes (muchas filas, columna orden).';
comment on table public.investigacion is 'Textos generales de la página Investigación (1 fila).';
comment on table public.investigacion_lineas is 'Líneas de investigación (muchas filas).';
comment on table public.investigacion_objetivos is 'Objetivos de las políticas de investigación (muchas filas).';
comment on table public.centro_estudiantes is 'Textos generales y contacto del Centro de Estudiantes (1 fila).';
comment on table public.ce_servicios is 'Servicios del Centro de Estudiantes (muchas filas).';
comment on table public.ce_junta_miembros is 'Miembros de la junta directiva del CE (muchas filas).';
comment on table public.ce_recursos is 'Recursos y anuncios del CE (muchas filas).';
comment on table public.biblioteca_libros is 'Libros de la biblioteca (muchas filas).';
comment on table public.perfil_persona is 'Perfil completo: persona, biografía y bibliografía (1 fila).';
comment on table public.mensajes_contacto is 'Bandeja de mensajes de los formularios del sitio (solo lectura desde web).';

-- ============================================================================
-- SEGURIDAD: RLS activado sin políticas => solo service_role (servidor) y tú
-- desde el dashboard. Los usuarios anónimos NO pueden leer estas tablas.
-- ============================================================================
do $$
declare t text;
begin
  foreach t in array array[
    'sitio','hero','manifiesto','mvv','departamentos','noticias','galeria_resenas',
    'perfiles_destacados','cita_destacada','areas_busqueda','carreras','horarios',
    'eventos','precios','entorno','faq','investigacion','investigacion_lineas',
    'investigacion_objetivos','centro_estudiantes','ce_servicios','ce_junta_miembros',
    'ce_recursos','biblioteca_libros','perfil_persona','mensajes_contacto'
  ] loop
    execute format('alter table public.%I enable row level security;', t);
  end loop;
end $$;

-- ============================================================================
-- FIN. Revisa las tablas en: Supabase → Table Editor (icono de dos tablas
-- en la barra izquierda). Ver guía en la respuesta del asistente.
-- ============================================================================
