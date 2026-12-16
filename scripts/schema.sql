-- ============================================================
-- Esquema de Base de Datos - Facultad de Ingeniería UCV
-- Compatible con PostgreSQL (Neon) y MySQL (PlanetScale)
-- ============================================================

-- ------------------------------------------------------------
-- Tabla principal de configuración de textos (config_textos)
-- Almacena todas las claves/valores editables desde el panel
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS config_textos (
    clave VARCHAR(128) PRIMARY KEY,
    valor JSONB NOT NULL DEFAULT '{}',
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_config_textos_actualizado_en ON config_textos(actualizado_en DESC);

-- ------------------------------------------------------------
-- Tabla de registros de la aplicación (contactos, inscripciones, etc.)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS registros_app (
    id BIGSERIAL PRIMARY KEY,
    clave VARCHAR(128) NOT NULL,
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_registros_app_clave_creado_en ON registros_app(clave, creado_en DESC);
CREATE INDEX IF NOT EXISTS idx_registros_app_creado_en ON registros_app(creado_en DESC);

-- ------------------------------------------------------------
-- Tabla de carreras (config_carreras)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS config_carreras (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL UNIQUE,
    activa BOOLEAN NOT NULL DEFAULT true,
    orden INT NOT NULL DEFAULT 0,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de trimestres (config_trimestres)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS config_trimestres (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(128) NOT NULL UNIQUE,
    activo BOOLEAN NOT NULL DEFAULT true,
    orden INT NOT NULL DEFAULT 0,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de sesiones de administrador (para serverless)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id VARCHAR(128) NOT NULL,
    usuario VARCHAR(128) NOT NULL,
    datos_json JSONB NOT NULL DEFAULT '{}',
    ip VARCHAR(45),
    user_agent TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    expira_en TIMESTAMPTZ NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_admin_sessions_expira_en ON admin_sessions(expira_en);
CREATE INDEX IF NOT EXISTS idx_admin_sessions_usuario ON admin_sessions(usuario);

-- ------------------------------------------------------------
-- Tabla de logs de seguridad
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_logs (
    id BIGSERIAL PRIMARY KEY,
    nivel VARCHAR(16) NOT NULL DEFAULT 'INFO',
    mensaje TEXT NOT NULL,
    ip VARCHAR(45),
    usuario VARCHAR(128),
    user_agent TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_security_logs_creado_en ON security_logs(creado_en DESC);
CREATE INDEX IF NOT EXISTS idx_security_logs_nivel ON security_logs(nivel);

-- ------------------------------------------------------------
-- Tabla de horarios (para panel docente)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios (
    id BIGSERIAL PRIMARY KEY,
    asignatura VARCHAR(255) NOT NULL,
    carrera VARCHAR(128),
    semestre VARCHAR(64),
    dia VARCHAR(32) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    aula VARCHAR(64),
    profesor VARCHAR(255),
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_horarios_carrera_semestre_dia ON horarios(carrera, semestre, dia);

-- ------------------------------------------------------------
-- Tabla de eventos (almanaque)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS eventos (
    id BIGSERIAL PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    hora_inicio TIME,
    hora_fin TIME,
    ubicacion VARCHAR(255),
    tipo VARCHAR(64),
    categoria VARCHAR(64),
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_eventos_fecha_inicio ON eventos(fecha_inicio);
CREATE INDEX IF NOT EXISTS idx_eventos_tipo ON eventos(tipo);

-- ------------------------------------------------------------
-- Tabla de precios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS precios (
    id BIGSERIAL PRIMARY KEY,
    concepto VARCHAR(255) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    moneda VARCHAR(3) NOT NULL DEFAULT 'VES',
    periodo VARCHAR(64),
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de inscripciones
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscripciones (
    id BIGSERIAL PRIMARY KEY,
    numero_solicitud VARCHAR(64) NOT NULL UNIQUE,
    datos_json JSONB NOT NULL DEFAULT '{}',
    estado VARCHAR(32) NOT NULL DEFAULT 'pendiente',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_inscripciones_estado ON inscripciones(estado);
CREATE INDEX IF NOT EXISTS idx_inscripciones_creado_en ON inscripciones(creado_en DESC);

-- ------------------------------------------------------------
-- Tabla de biblioteca/libros
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS biblioteca_libros (
    id BIGSERIAL PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    autor VARCHAR(255),
    descripcion TEXT,
    archivo_url TEXT,
    archivo_nombre VARCHAR(255),
    archivo_tipo VARCHAR(64),
    archivo_tamano BIGINT,
    categoria VARCHAR(128),
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de departamentos (para landing)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS departamentos (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    imagen_url TEXT,
    imagen_nombre VARCHAR(255),
    orden INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT true,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de galería/reseñas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS galeria (
    id BIGSERIAL PRIMARY KEY,
    titulo VARCHAR(255),
    descripcion TEXT,
    archivo_url TEXT NOT NULL,
    archivo_nombre VARCHAR(255),
    archivo_tipo VARCHAR(64),
    archivo_tamano BIGINT,
    orden INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT true,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de perfiles/bibliografía
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS perfiles (
    id BIGSERIAL PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    cargo VARCHAR(255),
    biografia TEXT,
    imagen_url TEXT,
    imagen_nombre VARCHAR(255),
    cita_destacada TEXT,
    autor_cita VARCHAR(255),
    enlace_perfil VARCHAR(512),
    orden INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT true,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- Tabla de pensum
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pensum (
    id BIGSERIAL PRIMARY KEY,
    carrera VARCHAR(128) NOT NULL,
    semestre VARCHAR(64) NOT NULL,
    asignatura VARCHAR(255) NOT NULL,
    codigo VARCHAR(32),
    creditos INT NOT NULL DEFAULT 0,
    tipo VARCHAR(64),
    prerrequisitos TEXT,
    datos_json JSONB NOT NULL DEFAULT '{}',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_pensum_carrera_semestre ON pensum(carrera, semestre);

-- ------------------------------------------------------------
-- Función para limpiar sesiones expiradas (ejecutar via cron/job)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION clean_expired_sessions() RETURNS INTEGER AS $$
DECLARE
    deleted_count INTEGER;
BEGIN
    DELETE FROM admin_sessions WHERE expira_en < NOW();
    GET DIAGNOSTICS deleted_count = ROW_COUNT;
    RETURN deleted_count;
END;
$$ LANGUAGE plpgsql;

-- ------------------------------------------------------------
-- Datos iniciales (seed)
-- ------------------------------------------------------------
INSERT INTO config_carreras (nombre, activa, orden) VALUES
    ('Ingeniería Civil', true, 1),
    ('Ingeniería Mecánica', true, 2),
    ('Ingeniería Eléctrica', true, 3),
    ('Ingeniería Química', true, 4)
ON CONFLICT (nombre) DO NOTHING;

INSERT INTO config_trimestres (nombre, activo, orden) VALUES
    ('1er Trimestre', true, 1),
    ('2do Trimestre', true, 2),
    ('3er Trimestre', true, 3)
ON CONFLICT (nombre) DO NOTHING;