-- ============================================================
-- Esquema para SUPABASE (SQL Editor → New query → Run)
-- Facultad de Ingeniería UCV
--
-- Ejecutar UNA VEZ en el proyecto de Supabase antes del primer
-- deploy. Estas dos tablas son todo lo que necesita el sitio.
-- ============================================================

-- ------------------------------------------------------------
-- 1. Tabla de claves de configuración (textos del sitio,
--    credenciales del admin, carreras, logos, etc.)
--    Cada fila = una clave con su valor en JSON.
-- ------------------------------------------------------------
create table if not exists public.config_textos (
    clave        text primary key,
    valor        jsonb not null,
    actualizado_en timestamptz not null default now()
);

-- ------------------------------------------------------------
-- 2. Tabla de listas de registros (horarios, eventos, precios,
--    contactos, galería, sesiones, rate-limit, logs...)
--    Cada fila = un registro; la "clave" agrupa la lista.
-- ------------------------------------------------------------
create table if not exists public.registros_app (
    id          bigint generated always as identity primary key,
    clave       text not null,
    datos_json  jsonb not null,
    creado_en   timestamptz not null default now()
);

create index if not exists registros_app_clave_id_idx
    on public.registros_app (clave, id);

-- ------------------------------------------------------------
-- 3. Permisos: la API REST se llama con la service_role key
--    (permiso total desde el servidor). Si en el futuro quieres
--    lecturas públicas anónimas, habilita RLS y agrega:
--
--    alter table public.config_textos enable row level security;
--    alter table public.registros_app enable row level security;
--    create policy "lectura publica" on public.config_textos
--        for select using (true);
-- ------------------------------------------------------------
alter table public.config_textos enable row level security;
alter table public.registros_app enable row level security;

-- Sin policies explícitas: solo la service_role key (desde el
-- servidor) tiene acceso. Las claves anon/authenticada quedan
-- bloqueadas por defecto.

-- ------------------------------------------------------------
-- 4. Bucket de storage para imágenes y documentos
--    (también se puede crear desde: Storage → New bucket)
-- ------------------------------------------------------------
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
    'uploads',
    'uploads',
    true,
    26214400, -- 25 MB
    array['image/jpeg','image/png','image/webp','image/gif','application/pdf','text/plain']
)
on conflict (id) do nothing;

-- Acceso público de lectura a los objetos del bucket
create policy "uploads lectura publica"
    on storage.objects for select
    using (bucket_id = 'uploads');

-- Escritura solo con service_role (desde el servidor): sin policy
-- de INSERT/UPDATE/DELETE para anon/authenticated.
