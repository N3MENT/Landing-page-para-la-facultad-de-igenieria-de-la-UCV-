-- ============================================================
-- Facultad de Ingeniería UCV - Esquema de Base de Datos
-- Modelo relacional normalizado (3NF)
-- Compatible MySQL 5.0/5.1+ y PostgreSQL
-- ============================================================

-- --------------------------------------------------------
-- Tabla: usuarios
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_usuario VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrador','editor','docente') NOT NULL DEFAULT 'docente',
    email VARCHAR(100),
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_nombre_usuario (nombre_usuario),
    KEY idx_usuarios_rol (rol),
    KEY idx_usuarios_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: carreras
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS carreras (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    codigo VARCHAR(20),
    duracion_trimestres INT UNSIGNED DEFAULT 10,
    modalidad ENUM('Presencial','Semipresencial','Distancia') DEFAULT 'Presencial',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_carreras_codigo (codigo),
    KEY idx_carreras_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: precios_trimestrales
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS precios_trimestrales (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    carrera_id INT UNSIGNED NOT NULL,
    trimestre VARCHAR(20) NOT NULL,
    matricula DECIMAL(12,2) DEFAULT 0.00,
    cuota DECIMAL(12,2) DEFAULT 0.00,
    moneda VARCHAR(10) DEFAULT 'USD',
    descuento DECIMAL(5,2) DEFAULT 0.00,
    vigencia_desde DATE,
    vigencia_hasta DATE,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_precios_carrera (carrera_id),
    KEY idx_precios_trimestre (trimestre),
    FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: horarios
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    carrera_id INT UNSIGNED NOT NULL,
    trimestre VARCHAR(20) NOT NULL,
    asignatura VARCHAR(100) NOT NULL,
    dias VARCHAR(50),
    hora_inicio TIME,
    hora_fin TIME,
    aula VARCHAR(20),
    profesor VARCHAR(100),
    turno ENUM('Mañana','Tarde','Noche','Sábado') DEFAULT 'Mañana',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_horarios_carrera (carrera_id),
    KEY idx_horarios_trimestre (trimestre),
    FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: eventos
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS eventos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    lugar VARCHAR(100),
    categoria VARCHAR(50),
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_eventos_fecha (fecha_inicio),
    KEY idx_eventos_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: inscripciones / aspirantes
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscripciones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_solicitud VARCHAR(30) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    cedula VARCHAR(20),
    email VARCHAR(100),
    telefono VARCHAR(20),
    carrera_id INT UNSIGNED,
    trimestre VARCHAR(20),
    estado ENUM('Pendiente','Aprobado','Rechazado','Inscrito') DEFAULT 'Pendiente',
    fecha_solicitud TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_numero_solicitud (numero_solicitud),
    KEY idx_inscripciones_cedula (cedula),
    KEY idx_inscripciones_email (email),
    KEY idx_inscripciones_estado (estado),
    KEY idx_inscripciones_carrera (carrera_id),
    FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: config_textos (placeholders y configuración del sitio)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS config_textos (
    clave VARCHAR(100) NOT NULL,
    valor TEXT,
    tipo ENUM('texto','numero','json','booleano') DEFAULT 'texto',
    descripcion VARCHAR(255),
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: configuracion_sitio (ajustes globales, analytics, etc.)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuracion_sitio (
    clave VARCHAR(100) NOT NULL,
    valor TEXT,
    tipo ENUM('texto','numero','booleano','json') DEFAULT 'texto',
    grupo VARCHAR(50) DEFAULT 'general',
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (clave),
    KEY idx_config_grupo (grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: sys_audit_logs (auditoría institucional)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_audit_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED,
    usuario_nombre VARCHAR(50),
    accion VARCHAR(100) NOT NULL,
    tabla_afectada VARCHAR(50),
    registro_id INT UNSIGNED,
    datos_antiguos TEXT,
    datos_nuevos TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_usuario (usuario_id),
    KEY idx_audit_accion (accion),
    KEY idx_audit_tabla (tabla_afectada),
    KEY idx_audit_creado_en (creado_en),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: registros_app (registro genérico para append-style)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS registros_app (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave VARCHAR(100) NOT NULL,
    datos_json TEXT,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_registros_clave (clave),
    KEY idx_registros_creado_en (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Datos iniciales (semilla)
-- --------------------------------------------------------
INSERT IGNORE INTO usuarios (nombre_usuario, password_hash, rol, email, activo)
VALUES ('admin', '$2y$12$z2Q5pCApRauMpe8n.hWvj.ca0Hl0w/wOHI3ZZuvtNZULjDo6PgaPq', 'administrador', 'admin@ucv.ve', 1);

INSERT IGNORE INTO carreras (nombre, codigo, duracion_trimestres, modalidad, activo)
VALUES 
    ('Ingeniería Civil', 'INGCIV-001', 10, 'Presencial', 1),
    ('Ingeniería Electrónica', 'INGELE-002', 10, 'Presencial', 1),
    ('Ingeniería Informática', 'INGINF-003', 10, 'Presencial', 1),
    ('Ingeniería Mecánica', 'INGMEC-004', 10, 'Presencial', 1);

INSERT IGNORE INTO config_textos (clave, valor, tipo, descripcion)
VALUES 
    ('NOMBRE_INSTITUCION', 'Facultad de Ingeniería UCV', 'texto', 'Nombre de la institución'),
    ('APP_NAME', 'Facultad de Ingeniería', 'texto', 'Nombre de la aplicación'),
    ('USE_DATABASE', 'false', 'booleano', 'Indicar si se usa base de datos');

INSERT IGNORE INTO configuracion_sitio (clave, valor, tipo, grupo)
VALUES 
    ('GOOGLE_ANALYTICS_ID', '', 'texto', 'analitica'),
    ('GOOGLE_TAG_MANAGER_ID', '', 'texto', 'analitica'),
    ('SITE_MAINTENANCE_MODE', 'false', 'booleano', 'sistema');

-- ============================================================
-- FIN DEL ESQUEMA
-- ============================================================