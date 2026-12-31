-- ============================================================================
-- Hospital de Curepto — Script SQL idempotente para cPanel / phpMyAdmin
-- Compatible con MySQL 5.7 / 8.0 y MariaDB 10.x (utf8mb4)
-- Seguro de ejecutar sobre bases de datos existentes: NO borra datos previos.
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(160) NOT NULL,
    usuario VARCHAR(100) NOT NULL,
    rut VARCHAR(25) DEFAULT '',
    correo VARCHAR(160) DEFAULT '',
    cargo VARCHAR(140) DEFAULT '',
    unidad VARCHAR(140) DEFAULT '',
    clave VARCHAR(255) NOT NULL DEFAULT '',
    rol VARCHAR(30) NOT NULL DEFAULT 'funcionario',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_usuarios_usuario (usuario),
    KEY idx_usuarios_rut (rut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inicio_hero (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(255) NOT NULL,
    subtitulo TEXT,
    texto_boton VARCHAR(120) DEFAULT '',
    enlace_boton VARCHAR(255) DEFAULT '',
    imagen VARCHAR(255) DEFAULT '',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inicio_accesos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(160) NOT NULL,
    descripcion VARCHAR(255) DEFAULT '',
    icono VARCHAR(40) DEFAULT '',
    imagen VARCHAR(255) DEFAULT '',
    enlace VARCHAR(255) DEFAULT '#',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accesos_destacados (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(160) DEFAULT '',
    subtitulo VARCHAR(160) DEFAULT '',
    imagen VARCHAR(255) DEFAULT '',
    enlace VARCHAR(255) DEFAULT '#',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS noticias (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(255) NOT NULL,
    resumen TEXT,
    contenido LONGTEXT,
    imagen VARCHAR(255) DEFAULT '',
    categoria VARCHAR(100) DEFAULT 'Institucional',
    color_tag VARCHAR(40) DEFAULT 'default',
    fecha DATE NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_noticias_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(160) NOT NULL,
    descripcion TEXT,
    imagen VARCHAR(255) DEFAULT '',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contacto (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(180) NOT NULL DEFAULT 'Hospital de Curepto',
    direccion VARCHAR(255) DEFAULT '',
    telefono VARCHAR(80) DEFAULT '',
    correo VARCHAR(160) DEFAULT '',
    mapa VARCHAR(120) DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redes_sociales (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    icono VARCHAR(40) DEFAULT '',
    enlace VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS instagram_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    instagram_id VARCHAR(80) DEFAULT '',
    access_token TEXT,
    fecha_token DATE DEFAULT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facebook_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    page_id VARCHAR(80) DEFAULT '',
    access_token TEXT,
    fecha_token DATE DEFAULT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quienes_somos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo_hero VARCHAR(255) NOT NULL DEFAULT '¿Quiénes somos?',
    texto_hero TEXT,
    historia LONGTEXT,
    mision LONGTEXT,
    vision LONGTEXT,
    compromiso LONGTEXT,
    imagen_principal VARCHAR(255) DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS directivos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(160) NOT NULL,
    cargo VARCHAR(160) NOT NULL,
    imagen VARCHAR(255) DEFAULT '',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS galeria (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(200) NOT NULL,
    categoria VARCHAR(100) DEFAULT 'General',
    descripcion TEXT,
    imagen VARCHAR(255) NOT NULL,
    vistas INT UNSIGNED NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Agrega la columna vistas si la tabla galeria ya existía sin ella
SET @sql_vistas := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE galeria ADD COLUMN vistas INT UNSIGNED NOT NULL DEFAULT 0 AFTER imagen',
        'SELECT 1'
    )
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'galeria'
      AND COLUMN_NAME = 'vistas'
);
PREPARE stmt_vistas FROM @sql_vistas;
EXECUTE stmt_vistas;
DEALLOCATE PREPARE stmt_vistas;

CREATE TABLE IF NOT EXISTS videos_galeria (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(200) NOT NULL,
    categoria VARCHAR(100) DEFAULT 'General',
    descripcion TEXT,
    youtube_url VARCHAR(255) NOT NULL,
    youtube_id VARCHAR(32) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS intranet_accesos_rapidos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(160) NOT NULL,
    descripcion VARCHAR(255) DEFAULT '',
    icono VARCHAR(40) DEFAULT '',
    imagen VARCHAR(255) DEFAULT '',
    enlace VARCHAR(255) DEFAULT '#',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS intranet_modulos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(160) NOT NULL,
    descripcion VARCHAR(255) DEFAULT '',
    icono VARCHAR(40) DEFAULT '',
    imagen VARCHAR(255) DEFAULT '',
    enlace VARCHAR(255) DEFAULT '#',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS intranet_documentos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT,
    categoria VARCHAR(100) DEFAULT 'General',
    archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    formato VARCHAR(20) DEFAULT 'PDF',
    tamano INT UNSIGNED NOT NULL DEFAULT 0,
    fecha_actualizacion DATE NOT NULL,
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_categorias (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(140) NOT NULL,
    descripcion VARCHAR(255) DEFAULT '',
    icono VARCHAR(40) DEFAULT '📚',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_cursos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    categoria_id INT UNSIGNED NOT NULL DEFAULT 0,
    titulo VARCHAR(220) NOT NULL,
    descripcion TEXT,
    imagen VARCHAR(255) DEFAULT '',
    tipo_contenido VARCHAR(40) NOT NULL DEFAULT 'texto',
    video_url VARCHAR(255) DEFAULT '',
    documento_url VARCHAR(255) DEFAULT '',
    contenido LONGTEXT,
    duracion VARCHAR(80) DEFAULT '',
    puntaje_aprobacion INT UNSIGNED NOT NULL DEFAULT 70,
    intentos_maximos INT UNSIGNED NOT NULL DEFAULT 3,
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_campus_cursos_cat (categoria_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_curso_documentos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    curso_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT,
    archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    formato VARCHAR(20) DEFAULT 'PDF',
    tamano INT UNSIGNED NOT NULL DEFAULT 0,
    fecha_actualizacion DATE NOT NULL,
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_curso_docs_curso (curso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_preguntas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    curso_id INT UNSIGNED NOT NULL,
    pregunta TEXT NOT NULL,
    tipo VARCHAR(40) NOT NULL DEFAULT 'alternativa',
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_campus_preguntas_curso (curso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_respuestas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pregunta_id INT UNSIGNED NOT NULL,
    respuesta TEXT NOT NULL,
    correcta TINYINT(1) NOT NULL DEFAULT 0,
    orden INT NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_campus_respuestas_preg (pregunta_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_resultados (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    curso_id INT UNSIGNED NOT NULL,
    usuario_run VARCHAR(30) NOT NULL,
    usuario_nombre VARCHAR(180) NOT NULL,
    puntaje INT UNSIGNED NOT NULL DEFAULT 0,
    aprobado TINYINT(1) NOT NULL DEFAULT 0,
    fecha_realizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_campus_res_curso_run (curso_id, usuario_run)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campus_certificados (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    curso_id INT UNSIGNED NOT NULL,
    usuario_run VARCHAR(30) NOT NULL,
    usuario_nombre VARCHAR(180) NOT NULL,
    codigo_certificado VARCHAR(80) NOT NULL,
    fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_certificado_codigo (codigo_certificado),
    KEY idx_campus_cert_curso_run (curso_id, usuario_run)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
