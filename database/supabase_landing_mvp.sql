-- ============================================================================
-- LANDING MVP — contenido y campos nuevos (idempotente)
-- Facultad de Ingeniería UCV
-- ============================================================================
-- Extiende el esquema de módulos con los campos que exige el MVP del landing
-- y siembra los textos/enlaces de ejemplo provistos. Seguro de re-ejecutar.
-- ============================================================================

-- Campos nuevos para los accesos directos y el banner de talento
alter table public.sitio
  add column if not exists cta_pensum_url      text not null default '',
  add column if not exists cta_tramites_url    text not null default '',
  add column if not exists acceso_calendario_url text not null default '';
alter table public.sitio
  add column if not exists acceso_programacion_url text not null default '',
  add column if not exists acceso_teg_url          text not null default '',
  add column if not exists acceso_servicio_url     text not null default '',
  add column if not exists acceso_campus_url       text not null default '',
  add column if not exists acceso_control_url      text not null default '',
  add column if not exists cta_mas_noticias_url    text not null default '';
alter table public.sitio
  add column if not exists enlace_inst_1_url text not null default '',
  add column if not exists enlace_inst_2_url text not null default '',
  add column if not exists enlace_inst_3_url text not null default '',
  add column if not exists enlace_inst_4_url text not null default '',
  add column if not exists enlace_legal_1_url text not null default '',
  add column if not exists enlace_legal_2_url text not null default '',
  add column if not exists enlace_legal_3_url text not null default '';

alter table public.departamentos
  add column if not exists enlace text not null default '';

alter table public.noticias
  add column if not exists enlace text not null default '';

-- Tabla nueva: banner "Proyección y Talento Estudiantil"
create table if not exists public.talento_estudiantil (
    id        smallint primary key default 1 check (id = 1),
    titulo    text not null default '',
    texto     text not null default '',
    imagen    text not null default '',
    boton     text not null default '',
    enlace    text not null default '',
    actualizado_en timestamptz not null default now()
);
alter table public.talento_estudiantil enable row level security;
insert into public.talento_estudiantil (id) values (1) on conflict (id) do nothing;

-- ============================================================================
-- CONTENIDO INICIAL (solo si la celda está vacía: no sobrescribe ediciones)
-- ============================================================================
insert into public.sitio (id) values (1) on conflict (id) do nothing;

update public.sitio set
  nombre_institucion = case when nombre_institucion = '' then 'Escuela de Ingeniería Mecánica — UCV' else nombre_institucion end,
  ano_fundacion = case when ano_fundacion = '' then '1958' else ano_fundacion end,
  lema_facultad = case when lema_facultad = '' then 'Formando ingenieros mecánicos líderes para el desarrollo tecnológico del país' else lema_facultad end,
  direccion = case when direccion = '' then 'Ciudad Universitaria de Caracas, Los Chaguaramos, Edificio de Ingeniería Mecánica, Caracas 1040, Venezuela.' else direccion end,
  telefono = case when telefono = '' then '+58-212-605-XXXX' else telefono end,
  copyright = case when copyright = '' then '© 2026 Escuela de Ingeniería Mecánica FI-UCV. Desarrollado por estudiantes de la EIM con soporte CTIC.' else copyright end,
  cta_pensum_url = case when cta_pensum_url = '' then 'pregrado.php#programas' else cta_pensum_url end,
  cta_tramites_url = case when cta_tramites_url = '' then 'comisiones-tramites.php' else cta_tramites_url end,
  acceso_calendario_url = case when acceso_calendario_url = '' then 'index.php?tab=eventos#programas' else acceso_calendario_url end,
  acceso_programacion_url = case when acceso_programacion_url = '' then 'index.php?tab=horarios#programas' else acceso_programacion_url end,
  acceso_teg_url = case when acceso_teg_url = '' then 'comisiones-tramites.php#teg' else acceso_teg_url end,
  acceso_servicio_url = case when acceso_servicio_url = '' then 'comisiones-tramites.php#servicio' else acceso_servicio_url end,
  acceso_campus_url = case when acceso_campus_url = '' then 'https://campusvirtualucv.org/login' else acceso_campus_url end,
  acceso_control_url = case when acceso_control_url = '' then 'https://www.ing.ucv.ve/ce' else acceso_control_url end,
  cta_mas_noticias_url = case when cta_mas_noticias_url = '' then 'noticias.php' else cta_mas_noticias_url end,
  enlace_inst_1_url = case when enlace_inst_1_url = '' then 'https://www.ucv.ve/' else enlace_inst_1_url end,
  enlace_inst_2_url = case when enlace_inst_2_url = '' then 'https://www.ing.ucv.ve/' else enlace_inst_2_url end,
  enlace_inst_3_url = case when enlace_inst_3_url = '' then 'http://biblioteca.ucv.ve/portalbc/sibucv.php' else enlace_inst_3_url end,
  enlace_inst_4_url = case when enlace_inst_4_url = '' then 'https://www.instagram.com/eim_ucv/' else enlace_inst_4_url end,
  enlace_legal_1_url = case when enlace_legal_1_url = '' then 'aviso-de-privacidad.php' else enlace_legal_1_url end,
  enlace_legal_2_url = case when enlace_legal_2_url = '' then 'terminos-de-uso.php' else enlace_legal_2_url end,
  enlace_legal_3_url = case when enlace_legal_3_url = '' then 'comisiones-tramites.php#contacto' else enlace_legal_3_url end,
  redes = case when redes = '[]'::jsonb then '[{"nombre":"Instagram (@eim_ucv)","url":"https://www.instagram.com/eim_ucv/","icono":"ig"},{"nombre":"Facebook","url":"https://www.facebook.com/eimucv","icono":"fb"}]'::jsonb else redes end,
  enlaces_footer = case when enlaces_footer = '[]'::jsonb then '[{"texto":"Portal UCV","url":"https://www.ucv.ve/","tipo":"inst"},{"texto":"Facultad de Ingeniería","url":"https://www.ing.ucv.ve/","tipo":"inst"},{"texto":"Biblioteca Central","url":"http://biblioteca.ucv.ve/portalbc/sibucv.php","tipo":"inst"},{"texto":"@eim_ucv","url":"https://www.instagram.com/eim_ucv/","tipo":"inst"},{"texto":"Aviso de privacidad","url":"aviso-de-privacidad.php","tipo":"legal"},{"texto":"Términos de uso","url":"terminos-de-uso.php","tipo":"legal"},{"texto":"Canal de contacto","url":"comisiones-tramites.php#contacto","tipo":"legal"}]'::jsonb else enlaces_footer end
where id = 1;

insert into public.hero (id) values (1) on conflict (id) do nothing;
update public.hero set
  titulo = case when titulo = '' then 'Escuela de Ingeniería Mecánica — UCV' else titulo end,
  subtitulo = case when subtitulo = '' then 'Formando ingenieros mecánicos líderes en diseño, energía, automatización y manufactura para el desarrollo tecnológico del país desde 1958.' else subtitulo end
where id = 1;

update public.talento_estudiantil set
  titulo = case when titulo = '' then 'Innovación hecha por estudiantes UCV' else titulo end,
  texto = case when texto = '' then 'La Escuela de Ingeniería Mecánica impulsa el talento estudiantil a través de agrupaciones y proyectos como Fórmula SAE UCV y ASME, donde los futuros ingenieros diseñan, construyen y compiten con soluciones reales de ingeniería.' else texto end,
  boton = case when boton = '' then 'Conoce la Vida Estudiantil' else boton end,
  enlace = case when enlace = '' then 'vida-estudiantil.php' else enlace end
where id = 1;

-- Departamentos del MVP: solo si la tabla está vacía
insert into public.departamentos (orden, nombre, descripcion, activo)
select v.orden, v.nombre, v.descripcion, true from (values
  (1, 'Automática', 'Sistemas de control, instrumentación y robótica.'),
  (2, 'Diseño', 'Mecánica de sólidos, diseño de máquinas y CAD/CAE.'),
  (3, 'Energética', 'Termodinámica, fluidos y sistemas térmicos/hidráulicos.'),
  (4, 'Tecnología de Producción', 'Materiales, manufactura y mantenimiento.')
) as v(orden, nombre, descripcion)
where not exists (select 1 from public.departamentos);

-- Noticias de ejemplo del MVP: solo si la tabla está vacía
insert into public.noticias (titulo, categoria, fecha, resumen, destacada, orden, activo)
select v.titulo, v.categoria, v.fecha, v.resumen, v.destacada, v.orden, true from (values
  ('Apertura de Concurso de Preparadores - Semestre 2026-1', 'Académico', date '2026-01-15', 'Convocatoria abierta para estudiantes interesados en apoyar las actividades académicas del semestre. Recepción de documentos hasta la fecha indicada en las bases.', true, 1),
  ('Cronograma de Defensa de Trabajos Especiales de Grado', 'Trámites', date '2026-01-20', 'Información sobre recepción de tomos y fechas de presentación de los trabajos especiales de grado.', false, 2),
  ('Inscripciones del semestre 2026-1', 'Académico', date '2026-01-10', 'Se habilita el proceso de inscripción de asignaturas para el periodo académico vigente.', false, 3),
  ('Convocatoria Fórmula SAE UCV', 'Eventos', date '2026-02-05', 'La agrupación estudiantil invita a participar en el equipo de diseño y construcción del monoplaza.', false, 4),
  ('Resultados del Concurso de Preparadores 2026-1', 'Académico', date '2026-02-10', 'Se publican los resultados del concurso de preparadores para las asignaturas del semestre 2026-1.', false, 5),
  ('Jornada de Inducción para Estudiantes de Nuevo Ingreso', 'Académico', date '2026-02-18', 'Actividad de bienvenida y orientación para los estudiantes que ingresan a la Escuela de Ingeniería Mecánica.', false, 6),
  ('Taller de AutoCAD aplicado al diseño mecánico', 'Eventos', date '2026-03-02', 'Taller práctico de dibujo técnico y modelado asistido por computadora abierto a la comunidad estudiantil.', false, 7),
  ('Calendario de Exámenes Finales del semestre 2026-1', 'Trámites', date '2026-03-12', 'Se habilita la consulta del cronograma de exámenes finales y las fechas de cierre de notas.', false, 8)
) as v(titulo, categoria, fecha, resumen, destacada, orden)
where not exists (select 1 from public.noticias);

-- ============================================================================
-- VISTA: exponer los campos nuevos al adaptador PHP
-- ============================================================================
drop view if exists public.v_modulos_contenido;
create view public.v_modulos_contenido with (security_invoker = true) as
with
n_dest as (
    select
        max(titulo) filter (where rn = 1) as titulo,
        (max(fecha) filter (where rn = 1))::text as fecha,
        max(resumen) filter (where rn = 1) as resumen,
        max(imagen) filter (where rn = 1) as imagen
    from (
        select row_number() over (order by orden, id) as rn, titulo, fecha, resumen, imagen
        from public.noticias where activo and destacada
    ) x
),
n_sec as (
    select
        max(categoria) filter (where rn = 1) as cat2, max(titulo) filter (where rn = 1) as tit2,
        (max(fecha) filter (where rn = 1))::text as fec2, max(imagen) filter (where rn = 1) as img2,
        max(categoria) filter (where rn = 2) as cat3, max(titulo) filter (where rn = 2) as tit3,
        (max(fecha) filter (where rn = 2))::text as fec3, max(imagen) filter (where rn = 2) as img3,
        max(categoria) filter (where rn = 3) as cat4, max(titulo) filter (where rn = 3) as tit4,
        (max(fecha) filter (where rn = 3))::text as fec4, max(imagen) filter (where rn = 3) as img4
    from (
        select row_number() over (order by orden, id) as rn, categoria, titulo, fecha, imagen
        from public.noticias where activo and not destacada
    ) x
),
dep as (
    select
        max(nombre) filter (where rn = 1) as n1, max(imagen) filter (where rn = 1) as i1,
        max(descripcion) filter (where rn = 1) as d1,
        max(nombre) filter (where rn = 2) as n2, max(imagen) filter (where rn = 2) as i2,
        max(descripcion) filter (where rn = 2) as d2,
        max(nombre) filter (where rn = 3) as n3, max(imagen) filter (where rn = 3) as i3,
        max(descripcion) filter (where rn = 3) as d3,
        max(nombre) filter (where rn = 4) as n4, max(imagen) filter (where rn = 4) as i4,
        max(descripcion) filter (where rn = 4) as d4,
        max(nombre) filter (where rn = 5) as n5, max(imagen) filter (where rn = 5) as i5,
        max(descripcion) filter (where rn = 5) as d5,
        max(nombre) filter (where rn = 6) as n6, max(imagen) filter (where rn = 6) as i6,
        max(descripcion) filter (where rn = 6) as d6
    from (
        select row_number() over (order by orden, id) as rn, nombre, imagen, descripcion
        from public.departamentos where activo
    ) x
),
gal as (
    select
        max(imagen) filter (where rn = 1) as img1, max(nombre) filter (where rn = 1) as nom1,
        max(resena) filter (where rn = 1) as res1,
        max(imagen) filter (where rn = 2) as img2, max(nombre) filter (where rn = 2) as nom2,
        max(resena) filter (where rn = 2) as res2,
        max(imagen) filter (where rn = 3) as img3, max(nombre) filter (where rn = 3) as nom3,
        max(resena) filter (where rn = 3) as res3
    from (
        select row_number() over (order by orden, id) as rn, imagen, nombre, resena
        from public.galeria_resenas where activo
    ) x
),
per as (
    select
        max(imagen) filter (where rn = 1) as img1,
        max(imagen) filter (where rn = 2) as img2,
        max(imagen) filter (where rn = 3) as img3
    from (
        select row_number() over (order by orden, id) as rn, imagen
        from public.perfiles_destacados where activo
    ) x
),
lin as (
    select
        max(titulo) filter (where rn = 1) as t1, max(texto) filter (where rn = 1) as x1,
        max(titulo) filter (where rn = 2) as t2, max(texto) filter (where rn = 2) as x2,
        max(titulo) filter (where rn = 3) as t3, max(texto) filter (where rn = 3) as x3
    from (
        select row_number() over (order by orden, id) as rn, titulo, texto
        from public.investigacion_lineas where activo
    ) x
),
obj as (
    select
        max(texto) filter (where rn = 1) as o1, max(texto) filter (where rn = 2) as o2,
        max(texto) filter (where rn = 3) as o3, max(texto) filter (where rn = 4) as o4
    from (
        select row_number() over (order by orden, id) as rn, texto
        from public.investigacion_objetivos where activo
    ) x
),
cs as (
    select
        max(titulo) filter (where rn = 1) as t1, max(texto) filter (where rn = 1) as x1,
        coalesce(max(array_to_string(items, E'\n')) filter (where rn = 1), '') as i1,
        max(titulo) filter (where rn = 2) as t2, max(texto) filter (where rn = 2) as x2,
        coalesce(max(array_to_string(items, E'\n')) filter (where rn = 2), '') as i2,
        max(titulo) filter (where rn = 3) as t3, max(texto) filter (where rn = 3) as x3,
        coalesce(max(array_to_string(items, E'\n')) filter (where rn = 3), '') as i3
    from (
        select row_number() over (order by orden, id) as rn, titulo, texto, items
        from public.ce_servicios where activo
    ) x
),
jm as (
    select
        max(cargo) filter (where rn = 1) as c1, max(nombre) filter (where rn = 1) as n1,
        max(periodo) filter (where rn = 1) as p1, max(iniciales) filter (where rn = 1) as v1,
        max(foto) filter (where rn = 1) as f1,
        max(cargo) filter (where rn = 2) as c2, max(nombre) filter (where rn = 2) as n2,
        max(periodo) filter (where rn = 2) as p2, max(iniciales) filter (where rn = 2) as v2,
        max(foto) filter (where rn = 2) as f2,
        max(cargo) filter (where rn = 3) as c3, max(nombre) filter (where rn = 3) as n3,
        max(periodo) filter (where rn = 3) as p3, max(iniciales) filter (where rn = 3) as v3,
        max(foto) filter (where rn = 3) as f3,
        max(cargo) filter (where rn = 4) as c4, max(nombre) filter (where rn = 4) as n4,
        max(periodo) filter (where rn = 4) as p4, max(iniciales) filter (where rn = 4) as v4,
        max(foto) filter (where rn = 4) as f4,
        max(cargo) filter (where rn = 5) as c5, max(nombre) filter (where rn = 5) as n5,
        max(periodo) filter (where rn = 5) as p5, max(iniciales) filter (where rn = 5) as v5,
        max(foto) filter (where rn = 5) as f5,
        max(cargo) filter (where rn = 6) as c6, max(nombre) filter (where rn = 6) as n6,
        max(periodo) filter (where rn = 6) as p6, max(iniciales) filter (where rn = 6) as v6,
        max(foto) filter (where rn = 6) as f6
    from (
        select row_number() over (order by orden, id) as rn, cargo, nombre, periodo, iniciales, foto
        from public.ce_junta_miembros where activo
    ) x
),
cr as (
    select
        max(tipo) filter (where rn = 1) as t1, max(titulo) filter (where rn = 1) as n1,
        max(texto) filter (where rn = 1) as x1, max(enlace) filter (where rn = 1) as e1,
        max(enlace_texto) filter (where rn = 1) as et1,
        max(tipo) filter (where rn = 2) as t2, max(titulo) filter (where rn = 2) as n2,
        max(texto) filter (where rn = 2) as x2, max(enlace) filter (where rn = 2) as e2,
        max(enlace_texto) filter (where rn = 2) as et2,
        max(tipo) filter (where rn = 3) as t3, max(titulo) filter (where rn = 3) as n3,
        max(texto) filter (where rn = 3) as x3, max(enlace) filter (where rn = 3) as e3,
        max(enlace_texto) filter (where rn = 3) as et3,
        max(tipo) filter (where rn = 4) as t4, max(titulo) filter (where rn = 4) as n4,
        max(texto) filter (where rn = 4) as x4, max(enlace) filter (where rn = 4) as e4,
        max(enlace_texto) filter (where rn = 4) as et4
    from (
        select row_number() over (order by orden, id) as rn, tipo, titulo, texto, enlace, enlace_texto
        from public.ce_recursos where activo
    ) x
),
lib as (
    select * from (
        select row_number() over (order by orden, id) as rn, titulo, autor, archivo, descripcion
        from public.biblioteca_libros where activo
    ) x where rn = 1
),
car1 as (
    select * from (
        select row_number() over (order by orden, id) as rn, *
        from public.carreras where activo
    ) x where rn = 1
)
select
    s.nombre_institucion  as "NOMBRE_INSTITUCION",
    s.ano_fundacion       as "ANO_FUNDACION",
    s.sigla_o_emblema     as "SIGLA_O_EMBLEMA",
    s.lema_facultad       as "LEMA_FACULTAD",
    s.logo_isotipo_url    as "LOGO_ISOTIPO_URL",
    s.logo_escuela_url    as "LOGO_ESCUELA_URL",
    s.logos_otros_url     as "LOGOS_OTROS_URL",
    s.cta_inscripcion     as "CTA_INSCRIPCION",
    s.cta_contacto_visita as "CTA_CONTACTO_O_VISITA",
    s.cta_ver_programas   as "CTA_VER_PROGRAMAS",
    s.cta_pensum_url      as "CTA_PENSUM_URL",
    s.cta_tramites_url    as "CTA_TRAMITES_URL",
    s.acceso_calendario_url as "ACCESO_CALENDARIO_URL",
    s.acceso_programacion_url as "ACCESO_PROGRAMACION_URL",
    s.acceso_teg_url      as "ACCESO_TEG_URL",
    s.acceso_servicio_url as "ACCESO_SERVICIO_URL",
    s.acceso_campus_url   as "ACCESO_CAMPUS_URL",
    s.acceso_control_url  as "ACCESO_CONTROL_URL",
    s.etiqueta_descubrir  as "ETIQUETA_DESCUBRIR",
    s.departamentos_titulo as "DEPARTAMENTOS_TITULO",
    s.areas_titulo        as "TITULO_AREAS",
    s.cta_mas_noticias    as "CTA_MAS_NOTICIAS",
    s.cta_mas_noticias_url as "CTA_MAS_NOTICIAS_URL",
    s.biblioteca_titulo   as "BIBLIOTECA_TITULO",
    s.biblioteca_nota     as "BIBLIOTECA_NOTA",
    s.direccion           as "DIRECCION",
    s.telefono            as "TELEFONO",
    s.copyright           as "COPYRIGHT",
    s.redes -> 0 ->> 'nombre' as "REDES_1",
    s.redes -> 1 ->> 'nombre' as "REDES_2",
    s.redes -> 2 ->> 'nombre' as "REDES_3",
    s.redes -> 3 ->> 'nombre' as "REDES_4",
    s.enlaces_footer -> 0 ->> 'texto' as "ENLACE_INST_1",
    s.enlaces_footer -> 1 ->> 'texto' as "ENLACE_INST_2",
    s.enlaces_footer -> 2 ->> 'texto' as "ENLACE_INST_3",
    s.enlaces_footer -> 3 ->> 'texto' as "ENLACE_INST_4",
    s.enlaces_footer -> 4 ->> 'texto' as "ENLACE_LEGAL_1",
    s.enlaces_footer -> 5 ->> 'texto' as "ENLACE_LEGAL_2",
    s.enlaces_footer -> 6 ->> 'texto' as "ENLACE_LEGAL_3",
    s.enlace_inst_1_url  as "ENLACE_INST_1_URL",
    s.enlace_inst_2_url  as "ENLACE_INST_2_URL",
    s.enlace_inst_3_url  as "ENLACE_INST_3_URL",
    s.enlace_inst_4_url  as "ENLACE_INST_4_URL",
    s.enlace_legal_1_url as "ENLACE_LEGAL_1_URL",
    s.enlace_legal_2_url as "ENLACE_LEGAL_2_URL",
    s.enlace_legal_3_url as "ENLACE_LEGAL_3_URL",

    h.video_url    as "HERO_VIDEO_URL",
    h.poster_url   as "HERO_POSTER_URL",
    h.imagen_url   as "HERO_IMAGEN_URL",
    h.titulo       as "TITULO_FACULTAD",
    h.subtitulo    as "SUBTITULO_HERO",

    m.linea_1 as "MANIFIESTO_LINEA_1",
    m.linea_2 as "MANIFIESTO_LINEA_2",
    m.texto   as "MANIFIESTO_TEXTO",
    m.cta     as "MANIFIESTO_CTA",

    v.mision  as "MISION_TEXTO",
    v.vision  as "VISION_TEXTO",
    v.valores as "VALORES_TEXTO",

    dep.n1 as "DEPARTAMENTO_NOMBRE_1", dep.i1 as "DEPARTAMENTO_IMG_1", dep.i1 as "DEPARTAMENTO_ARCHIVO_1", dep.d1 as "DEPARTAMENTO_DESC_1",
    dep.n2 as "DEPARTAMENTO_NOMBRE_2", dep.i2 as "DEPARTAMENTO_IMG_2", dep.i2 as "DEPARTAMENTO_ARCHIVO_2", dep.d2 as "DEPARTAMENTO_DESC_2",
    dep.n3 as "DEPARTAMENTO_NOMBRE_3", dep.i3 as "DEPARTAMENTO_IMG_3", dep.i3 as "DEPARTAMENTO_ARCHIVO_3", dep.d3 as "DEPARTAMENTO_DESC_3",
    dep.n4 as "DEPARTAMENTO_NOMBRE_4", dep.i4 as "DEPARTAMENTO_IMG_4", dep.i4 as "DEPARTAMENTO_ARCHIVO_4", dep.d4 as "DEPARTAMENTO_DESC_4",
    dep.n5 as "DEPARTAMENTO_NOMBRE_5", dep.i5 as "DEPARTAMENTO_IMG_5", dep.i5 as "DEPARTAMENTO_ARCHIVO_5", dep.d5 as "DEPARTAMENTO_DESC_5",
    dep.n6 as "DEPARTAMENTO_NOMBRE_6", dep.i6 as "DEPARTAMENTO_IMG_6", dep.i6 as "DEPARTAMENTO_ARCHIVO_6", dep.d6 as "DEPARTAMENTO_DESC_6",

    nd.titulo as "NOTICIA_LIDER_TITULO", nd.fecha as "NOTICIA_LIDER_FECHA",
    nd.resumen as "NOTICIA_LIDER_RESUMEN", nd.imagen as "NOTICIA_LIDER_IMG",
    n_sec.cat2 as "CATEGORIA_NOTICIA_2", n_sec.tit2 as "TITULO_NOTICIA_2",
    n_sec.fec2 as "FECHA_NOTICIA_2", n_sec.img2 as "IMAGEN_NOTICIA_2",
    n_sec.cat3 as "CATEGORIA_NOTICIA_3", n_sec.tit3 as "TITULO_NOTICIA_3",
    n_sec.fec3 as "FECHA_NOTICIA_3", n_sec.img3 as "IMAGEN_NOTICIA_3",
    n_sec.cat4 as "CATEGORIA_NOTICIA_4", n_sec.tit4 as "TITULO_NOTICIA_4",
    n_sec.fec4 as "FECHA_NOTICIA_4", n_sec.img4 as "IMAGEN_NOTICIA_4",

    gal.img1 as "GALERIA_1", gal.img1 as "GALERIA_ARCHIVO_1",
    gal.nom1 as "NOMBRE_IMAGEN_1", coalesce(gal.res1, '') as "REESENA_1",
    gal.img2 as "GALERIA_2", gal.img2 as "GALERIA_ARCHIVO_2",
    gal.nom2 as "NOMBRE_IMAGEN_2", coalesce(gal.res2, '') as "REESENA_2",
    gal.img3 as "GALERIA_3", gal.img3 as "GALERIA_ARCHIVO_3",
    gal.nom3 as "NOMBRE_IMAGEN_3", coalesce(gal.res3, '') as "REESENA_3",

    per.img1 as "PERFIL_IMG_1", per.img2 as "PERFIL_IMG_2", per.img3 as "PERFIL_IMG_3",

    c.cita   as "CITA_DESTACADA",
    c.autor  as "AUTOR_CITA",
    c.enlace as "ENLACE_PERFIL",
    coalesce(nullif(pp.nombre, ''), c.autor) as "NOMBRE_PERSONA",
    pp.biografia as "BIOGRAFIA",
    pp.foto      as "FOTO_PERSONA_ARCHIVO",
    pp.bibliografia_archivo as "BIBLIOGRAFIA_ARCHIVO",

    (select coalesce(string_agg(nombre, ' | ' order by orden, id), '') from public.areas_busqueda where activo) as "AREAS_LISTA",

    e.titular as "TITULAR_ENTORNO",
    e.texto   as "TEXTO_ENTORNO",
    e.cta     as "CTA_ENTORNO",

    t.titulo as "TALENTO_TITULO",
    t.texto  as "TALENTO_TEXTO",
    t.imagen as "TALENTO_IMAGEN",
    t.boton  as "TALENTO_BOTON",
    t.enlace as "TALENTO_ENLACE",

    i.eyebrow                    as "INV_EYEBROW",
    i.titulo                     as "INV_TITULO",
    i.intro                      as "INV_INTRO",
    i.direccion_titulo           as "INV_DIRECCION_TITULO",
    i.direccion_subtitulo        as "INV_DIRECCION_SUBTITULO",
    i.direccion_lead_titulo      as "INV_DIRECCION_LEAD_TITULO",
    i.direccion_lead             as "INV_DIRECCION_LEAD",
    i.direccion_texto_1          as "INV_DIRECCION_TEXTO_1",
    i.direccion_texto_2          as "INV_DIRECCION_TEXTO_2",
    i.mv_titulo                  as "INV_MV_TITULO",
    i.mv_subtitulo               as "INV_MV_SUBTITULO",
    i.mision_titulo              as "INV_MISION_TITULO",
    i.mision_texto               as "INV_MISION_TEXTO",
    i.vision_titulo              as "INV_VISION_TITULO",
    i.vision_texto               as "INV_VISION_TEXTO",
    i.lineas_titulo              as "INV_LINEAS_TITULO",
    i.lineas_intro               as "INV_LINEAS_INTRO",
    i.politicas_titulo           as "INV_POLITICAS_TITULO",
    i.politicas_subtitulo        as "INV_POLITICAS_SUBTITULO",
    i.politicas_texto            as "INV_POLITICAS_TEXTO",
    i.objetivos_titulo           as "INV_OBJETIVOS_TITULO",
    lin.t1 as "INV_LINEA_1_TITULO", lin.x1 as "INV_LINEA_1_TEXTO",
    lin.t2 as "INV_LINEA_2_TITULO", lin.x2 as "INV_LINEA_2_TEXTO",
    lin.t3 as "INV_LINEA_3_TITULO", lin.x3 as "INV_LINEA_3_TEXTO",
    obj.o1 as "INV_OBJETIVO_1", obj.o2 as "INV_OBJETIVO_2",
    obj.o3 as "INV_OBJETIVO_3", obj.o4 as "INV_OBJETIVO_4",

    ce.eyebrow             as "CE_EYEBROW",
    ce.titulo              as "CE_TITULO",
    ce.intro               as "CE_INTRO",
    ce.servicios_titulo    as "CE_SERVICIOS_TITULO",
    ce.servicios_subtitulo as "CE_SERVICIOS_SUBTITULO",
    ce.junta_titulo        as "CE_JUNTA_TITULO",
    ce.junta_subtitulo     as "CE_JUNTA_SUBTITULO",
    ce.junta_nota          as "CE_JUNTA_NOTA",
    ce.recursos_titulo     as "CE_RECURSOS_TITULO",
    ce.recursos_subtitulo  as "CE_RECURSOS_SUBTITULO",
    ce.contacto_titulo     as "CE_CONTACTO_TITULO",
    ce.contacto_subtitulo  as "CE_CONTACTO_SUBTITULO",
    ce.correo              as "CE_CORREO",
    ce.horario_atencion    as "CE_HORARIO",
    ce.ubicacion           as "CE_UBICACION",
    ce.nav  -> 0 ->> 'texto' as "CE_NAV_1_TEXTO", ce.nav  -> 0 ->> 'enlace' as "CE_NAV_1_ENLACE",
    ce.nav  -> 1 ->> 'texto' as "CE_NAV_2_TEXTO", ce.nav  -> 1 ->> 'enlace' as "CE_NAV_2_ENLACE",
    ce.nav  -> 2 ->> 'texto' as "CE_NAV_3_TEXTO", ce.nav  -> 2 ->> 'enlace' as "CE_NAV_3_ENLACE",
    ce.nav  -> 3 ->> 'texto' as "CE_NAV_4_TEXTO", ce.nav  -> 3 ->> 'enlace' as "CE_NAV_4_ENLACE",
    ce.cta  -> 0 ->> 'texto' as "CE_CTA_1_TEXTO", ce.cta  -> 0 ->> 'enlace' as "CE_CTA_1_ENLACE",
    ce.cta  -> 1 ->> 'texto' as "CE_CTA_2_TEXTO", ce.cta  -> 1 ->> 'enlace' as "CE_CTA_2_ENLACE",

    cs.t1 as "CE_SERVICIO_1_TITULO", cs.x1 as "CE_SERVICIO_1_TEXTO", cs.i1 as "CE_SERVICIO_1_ITEMS",
    cs.t2 as "CE_SERVICIO_2_TITULO", cs.x2 as "CE_SERVICIO_2_TEXTO", cs.i2 as "CE_SERVICIO_2_ITEMS",
    cs.t3 as "CE_SERVICIO_3_TITULO", cs.x3 as "CE_SERVICIO_3_TEXTO", cs.i3 as "CE_SERVICIO_3_ITEMS",

    jm.c1 as "CE_MIEMBRO_1_CARGO", jm.n1 as "CE_MIEMBRO_1_NOMBRE", jm.p1 as "CE_MIEMBRO_1_PERIODO",
    jm.v1 as "CE_MIEMBRO_1_INICIALES", jm.f1 as "CE_MIEMBRO_1_FOTO",
    jm.c2 as "CE_MIEMBRO_2_CARGO", jm.n2 as "CE_MIEMBRO_2_NOMBRE", jm.p2 as "CE_MIEMBRO_2_PERIODO",
    jm.v2 as "CE_MIEMBRO_2_INICIALES", jm.f2 as "CE_MIEMBRO_2_FOTO",
    jm.c3 as "CE_MIEMBRO_3_CARGO", jm.n3 as "CE_MIEMBRO_3_NOMBRE", jm.p3 as "CE_MIEMBRO_3_PERIODO",
    jm.v3 as "CE_MIEMBRO_3_INICIALES", jm.f3 as "CE_MIEMBRO_3_FOTO",
    jm.c4 as "CE_MIEMBRO_4_CARGO", jm.n4 as "CE_MIEMBRO_4_NOMBRE", jm.p4 as "CE_MIEMBRO_4_PERIODO",
    jm.v4 as "CE_MIEMBRO_4_INICIALES", jm.f4 as "CE_MIEMBRO_4_FOTO",
    jm.c5 as "CE_MIEMBRO_5_CARGO", jm.n5 as "CE_MIEMBRO_5_NOMBRE", jm.p5 as "CE_MIEMBRO_5_PERIODO",
    jm.v5 as "CE_MIEMBRO_5_INICIALES", jm.f5 as "CE_MIEMBRO_5_FOTO",
    jm.c6 as "CE_MIEMBRO_6_CARGO", jm.n6 as "CE_MIEMBRO_6_NOMBRE", jm.p6 as "CE_MIEMBRO_6_PERIODO",
    jm.v6 as "CE_MIEMBRO_6_INICIALES", jm.f6 as "CE_MIEMBRO_6_FOTO",

    cr.t1 as "CE_RECURSO_1_TIPO", cr.n1 as "CE_RECURSO_1_TITULO", cr.x1 as "CE_RECURSO_1_TEXTO",
    cr.e1 as "CE_RECURSO_1_ENLACE", cr.et1 as "CE_RECURSO_1_ENLACE_TEXTO",
    cr.t2 as "CE_RECURSO_2_TIPO", cr.n2 as "CE_RECURSO_2_TITULO", cr.x2 as "CE_RECURSO_2_TEXTO",
    cr.e2 as "CE_RECURSO_2_ENLACE", cr.et2 as "CE_RECURSO_2_ENLACE_TEXTO",
    cr.t3 as "CE_RECURSO_3_TIPO", cr.n3 as "CE_RECURSO_3_TITULO", cr.x3 as "CE_RECURSO_3_TEXTO",
    cr.e3 as "CE_RECURSO_3_ENLACE", cr.et3 as "CE_RECURSO_3_ENLACE_TEXTO",
    cr.t4 as "CE_RECURSO_4_TIPO", cr.n4 as "CE_RECURSO_4_TITULO", cr.x4 as "CE_RECURSO_4_TEXTO",
    cr.e4 as "CE_RECURSO_4_ENLACE", cr.et4 as "CE_RECURSO_4_ENLACE_TEXTO",

    car1.nombre            as "TITULO_CATALOGO",
    car1.titulo_otorgado   as "TITULO_OTORGADO",
    car1.codigo_oficial    as "CODIGO_OFICIAL",
    car1.duracion_trimestres as "DURACION_TRIMESTRES",
    car1.modalidad         as "MODALIDAD",
    car1.creditos          as "CREDITOS",
    car1.plan_estudios     as "PLAN_ESTUDIOS",
    car1.requisitos        as "REQUISITOS",
    car1.pensum_archivo    as "PENSUM_ARCHIVO",

    lib.titulo      as "LIBRO_TITULO_1",
    lib.autor       as "LIBRO_AUTOR_1",
    lib.archivo     as "LIBRO_ARCHIVO_1",
    lib.descripcion as "LIBRO_DESC_1",

    (select coalesce(jsonb_agg(c.nombre order by c.orden, c.id), '[]'::jsonb) from public.carreras c where c.activo) as "CARRERAS",
    (select coalesce(jsonb_agg(to_jsonb(c) order by c.orden, c.id), '[]'::jsonb) from public.carreras c where c.activo) as "CARRERAS_DETALLE",
    (select coalesce(jsonb_agg(distinct tr.trimestre order by tr.trimestre), '[]'::jsonb) from (
        select trimestre from public.horarios where activo and trimestre <> ''
        union select trimestre from public.precios where activo and trimestre <> ''
    ) tr) as "TRIMESTRES",
    (select coalesce(jsonb_agg(to_jsonb(p) order by p.id), '[]'::jsonb) from public.precios p where p.activo) as "PRECIOS",
    (select coalesce(jsonb_agg(to_jsonb(o) order by o.id), '[]'::jsonb) from public.horarios o where o.activo) as "HORARIOS",
    (select coalesce(jsonb_agg(to_jsonb(ev) order by ev.fecha_inicio nulls last, ev.id), '[]'::jsonb) from public.eventos ev where ev.activo) as "EVENTOS",
    (select coalesce(jsonb_agg(to_jsonb(b) order by b.orden, b.id), '[]'::jsonb) from public.biblioteca_libros b where b.activo) as "BIBLIOTECA",
    (select coalesce(jsonb_agg(to_jsonb(d) order by d.orden, d.id), '[]'::jsonb) from public.departamentos d where d.activo) as "DEPARTAMENTOS",
    (select coalesce(jsonb_agg(to_jsonb(n) order by n.orden, n.id), '[]'::jsonb) from public.noticias n where n.activo) as "NOTICIAS",
    (select coalesce(jsonb_agg(to_jsonb(g) order by g.orden, g.id), '[]'::jsonb) from public.galeria_resenas g where g.activo) as "GALERIA",
    (select coalesce(jsonb_agg(to_jsonb(a) order by a.orden, a.id), '[]'::jsonb) from public.areas_busqueda a where a.activo) as "AREAS",
    (select coalesce(jsonb_agg(to_jsonb(f) order by f.orden, f.id), '[]'::jsonb) from public.faq f where f.activo) as "FAQS",
    (select coalesce(jsonb_agg(to_jsonb(l) order by l.orden, l.id), '[]'::jsonb) from public.investigacion_lineas l where l.activo) as "INV_LINEAS_LISTA",
    (select coalesce(jsonb_agg(to_jsonb(o) order by o.orden, o.id), '[]'::jsonb) from public.investigacion_objetivos o where o.activo) as "INV_OBJETIVOS_LISTA",
    (select coalesce(jsonb_agg(to_jsonb(s) order by s.orden, s.id), '[]'::jsonb) from public.ce_servicios s where s.activo) as "CE_SERVICIOS_LISTA",
    (select coalesce(jsonb_agg(to_jsonb(j) order by j.orden, j.id), '[]'::jsonb) from public.ce_junta_miembros j where j.activo) as "CE_JUNTA_LISTA",
    (select coalesce(jsonb_agg(to_jsonb(r) order by r.orden, r.id), '[]'::jsonb) from public.ce_recursos r where r.activo) as "CE_RECURSOS_LISTA",
    (select coalesce(jsonb_agg(to_jsonb(m) order by m.creado_en desc), '[]'::jsonb) from public.mensajes_contacto m where m.tipo in ('contacto-general', 'centro-estudiantes')) as "CONTACTOS",
    (select coalesce(jsonb_agg(to_jsonb(m) order by m.creado_en desc), '[]'::jsonb) from public.mensajes_contacto m where m.tipo = 'aspirante') as "INSCRIPCIONES"
from public.sitio s
cross join public.hero h
cross join public.manifiesto m
cross join public.mvv v
cross join public.cita_destacada c
cross join public.entorno e
cross join public.investigacion i
cross join public.centro_estudiantes ce
cross join public.perfil_persona pp
cross join public.talento_estudiantil t
left join n_dest nd on true
left join n_sec  on true
left join dep    on true
left join gal    on true
left join per    on true
left join lin    on true
left join obj    on true
left join cs     on true
left join jm     on true
left join cr     on true
left join lib    on true
left join car1   on true;

revoke all on public.v_modulos_contenido from anon, authenticated;
grant select on public.v_modulos_contenido to service_role;

comment on view public.v_modulos_contenido is
  'Mapeo único de las tablas de módulos (incluye landing MVP) a los placeholders y listados que consume el sitio PHP.';
