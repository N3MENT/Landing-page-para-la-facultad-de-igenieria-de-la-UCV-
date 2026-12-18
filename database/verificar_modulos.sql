-- ============================================================================
-- VERIFICACIÓN DE LAS TABLAS DE MÓDULOS
-- Ejecutar en Supabase → SQL Editor → New query → Run.
-- Seguro: solo SELECT, no modifica nada.
-- ============================================================================

-- 1) ¿Están creadas las 26 tablas y cuántas columnas tiene cada una?
select
    t.table_name as tabla,
    (select count(*)
       from information_schema.columns c
      where c.table_schema = 'public'
        and c.table_name = t.table_name) as columnas
from information_schema.tables t
where t.table_schema = 'public'
  and t.table_type = 'BASE TABLE'
  and t.table_name in (
    'sitio','hero','manifiesto','mvv','departamentos','noticias','galeria_resenas',
    'perfiles_destacados','cita_destacada','areas_busqueda','carreras','horarios',
    'eventos','precios','entorno','faq','investigacion','investigacion_lineas',
    'investigacion_objetivos','centro_estudiantes','ce_servicios','ce_junta_miembros',
    'ce_recursos','biblioteca_libros','perfil_persona','mensajes_contacto'
  )
order by t.table_name;

-- 2) ¿Cuántas filas tiene cada tabla? (las singleton deben tener 1)
select 'sitio' as tabla, count(*) as filas from public.sitio
union all select 'hero', count(*) from public.hero
union all select 'manifiesto', count(*) from public.manifiesto
union all select 'mvv', count(*) from public.mvv
union all select 'departamentos', count(*) from public.departamentos
union all select 'noticias', count(*) from public.noticias
union all select 'galeria_resenas', count(*) from public.galeria_resenas
union all select 'perfiles_destacados', count(*) from public.perfiles_destacados
union all select 'cita_destacada', count(*) from public.cita_destacada
union all select 'areas_busqueda', count(*) from public.areas_busqueda
union all select 'carreras', count(*) from public.carreras
union all select 'horarios', count(*) from public.horarios
union all select 'eventos', count(*) from public.eventos
union all select 'precios', count(*) from public.precios
union all select 'entorno', count(*) from public.entorno
union all select 'faq', count(*) from public.faq
union all select 'investigacion', count(*) from public.investigacion
union all select 'investigacion_lineas', count(*) from public.investigacion_lineas
union all select 'investigacion_objetivos', count(*) from public.investigacion_objetivos
union all select 'centro_estudiantes', count(*) from public.centro_estudiantes
union all select 'ce_servicios', count(*) from public.ce_servicios
union all select 'ce_junta_miembros', count(*) from public.ce_junta_miembros
union all select 'ce_recursos', count(*) from public.ce_recursos
union all select 'biblioteca_libros', count(*) from public.biblioteca_libros
union all select 'perfil_persona', count(*) from public.perfil_persona
union all select 'mensajes_contacto', count(*) from public.mensajes_contacto
order by tabla;

-- 3) Seguridad: todas deben salir con rowsecurity = true
select tablename as tabla, rowsecurity as rls_activo
from pg_tables
where schemaname = 'public'
  and tablename in (
    'sitio','hero','manifiesto','mvv','departamentos','noticias','galeria_resenas',
    'perfiles_destacados','cita_destacada','areas_busqueda','carreras','horarios',
    'eventos','precios','entorno','faq','investigacion','investigacion_lineas',
    'investigacion_objetivos','centro_estudiantes','ce_servicios','ce_junta_miembros',
    'ce_recursos','biblioteca_libros','perfil_persona','mensajes_contacto'
  )
order by tablename;
