-- =====================================================================
-- CodigoUST · Bolsa de trabajo CICS-UST
-- Esquema de la base de datos (13 tablas) para MariaDB 10.5 o superior
--
-- Uso (desde la terminal del servidor):
--   mariadb -u USUARIO -p NOMBRE_DE_LA_BASE < datos/schema.sql
--
-- Este archivo NO crea la base de datos: en el servidor ya se te asigna
-- una. Si trabajas en tu equipo, créala antes con:
--   CREATE DATABASE codigoust CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--
-- Es seguro ejecutarlo varias veces: usa CREATE TABLE IF NOT EXISTS y no
-- borra nada. Para empezar de cero usa datos/reiniciar.sql.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Catálogo institucional
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS escuela (
    id_escuela      INT           NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(150)  NOT NULL,
    siglas          VARCHAR(20)   NOT NULL,
    direccion       VARCHAR(200)  NOT NULL,
    alcaldia        VARCHAR(60)   NOT NULL,
    codigo_postal   CHAR(5)       NOT NULL,
    telefono        VARCHAR(20)   NULL,
    sitio_web       VARCHAR(200)  NULL,
    PRIMARY KEY (id_escuela),
    UNIQUE KEY uq_escuela_siglas (siglas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carrera (
    id_carrera          INT           NOT NULL AUTO_INCREMENT,
    id_escuela          INT           NOT NULL,
    nombre              VARCHAR(100)  NOT NULL,
    descripcion         TEXT          NULL,
    requisitos_ingreso  TEXT          NOT NULL,
    perfil_ingreso      TEXT          NOT NULL,
    perfil_egreso       TEXT          NOT NULL,
    duracion_semestres  TINYINT       NULL,
    creditos_totales    SMALLINT      NULL,
    activa              BOOLEAN       NOT NULL DEFAULT 1,
    PRIMARY KEY (id_carrera),
    UNIQUE KEY uq_carrera_escuela_nombre (id_escuela, nombre),
    CONSTRAINT fk_carrera_escuela FOREIGN KEY (id_escuela)
        REFERENCES escuela (id_escuela) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS area_trabajo (
    id_area      INT           NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(100)  NOT NULL,
    descripcion  TEXT          NULL,
    PRIMARY KEY (id_area),
    UNIQUE KEY uq_area_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS habilidad (
    id_habilidad  INT                                NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(80)                        NOT NULL,
    tipo          ENUM('Técnica','Blanda','Idioma')  NOT NULL,
    grupo         VARCHAR(30)                        NULL,
    PRIMARY KEY (id_habilidad),
    UNIQUE KEY uq_habilidad_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carrera_area (
    id_carrera  INT NOT NULL,
    id_area     INT NOT NULL,
    PRIMARY KEY (id_carrera, id_area),
    CONSTRAINT fk_carrera_area_carrera FOREIGN KEY (id_carrera)
        REFERENCES carrera (id_carrera) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_carrera_area_area FOREIGN KEY (id_area)
        REFERENCES area_trabajo (id_area) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Usuarios
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS usuario (
    id_usuario        INT                        NOT NULL AUTO_INCREMENT,
    correo            VARCHAR(120)               NOT NULL,
    contrasena_hash   VARCHAR(255)               NOT NULL,
    rol               ENUM('alumno','empresa')   NOT NULL,
    fecha_registro    DATETIME                   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso     DATETIME                   NULL,
    PRIMARY KEY (id_usuario),
    UNIQUE KEY uq_usuario_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumno (
    id_alumno          INT                                      NOT NULL AUTO_INCREMENT,
    id_usuario         INT                                      NOT NULL,
    boleta             CHAR(10)                                 NOT NULL,
    nombre             VARCHAR(60)                              NOT NULL,
    apellido_paterno   VARCHAR(60)                              NOT NULL,
    apellido_materno   VARCHAR(60)                              NULL,
    telefono           VARCHAR(15)                              NULL,
    id_carrera         INT                                      NOT NULL,
    situacion          ENUM('Estudiante','Egresado','Titulado') NOT NULL,
    semestre_actual    TINYINT                                  NULL,
    resumen_perfil     TEXT                                     NULL,
    ruta_cv            VARCHAR(255)                             NULL,
    PRIMARY KEY (id_alumno),
    UNIQUE KEY uq_alumno_usuario (id_usuario),
    UNIQUE KEY uq_alumno_boleta (boleta),
    KEY ix_alumno_carrera (id_carrera),
    CONSTRAINT fk_alumno_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_alumno_carrera FOREIGN KEY (id_carrera)
        REFERENCES carrera (id_carrera) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa (
    id_empresa        INT           NOT NULL AUTO_INCREMENT,
    id_usuario        INT           NOT NULL,
    razon_social      VARCHAR(150)  NOT NULL,
    nombre_comercial  VARCHAR(100)  NOT NULL,
    rfc               VARCHAR(13)   NOT NULL,
    giro              VARCHAR(80)   NOT NULL,
    descripcion       TEXT          NULL,
    sitio_web         VARCHAR(200)  NULL,
    telefono          VARCHAR(15)   NOT NULL,
    correo_contacto   VARCHAR(120)  NOT NULL,
    direccion         VARCHAR(200)  NOT NULL,
    alcaldia          VARCHAR(60)   NOT NULL,
    ruta_logo         VARCHAR(255)  NULL,
    ruta_foto         VARCHAR(255)  NULL,
    PRIMARY KEY (id_empresa),
    UNIQUE KEY uq_empresa_usuario (id_usuario),
    UNIQUE KEY uq_empresa_rfc (rfc),
    CONSTRAINT fk_empresa_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Vacantes y relaciones
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS vacante (
    id_vacante         INT            NOT NULL AUTO_INCREMENT,
    id_empresa         INT            NOT NULL,
    id_area            INT            NOT NULL,
    titulo             VARCHAR(120)   NOT NULL,
    descripcion        TEXT           NOT NULL,
    requisitos         TEXT           NULL,
    herramientas       TEXT           NULL,
    sueldo_min         DECIMAL(10,2)  NOT NULL,
    sueldo_max         DECIMAL(10,2)  NULL,
    tipo_contrato      ENUM('Tiempo completo','Medio tiempo','Por proyecto','Honorarios','Prácticas profesionales') NOT NULL,
    duracion_meses     TINYINT        NULL,
    horario            VARCHAR(80)    NULL,
    modalidad          ENUM('Presencial','Híbrido','Remoto') NOT NULL,
    condiciones        TEXT           NULL,
    num_plazas         TINYINT        NOT NULL DEFAULT 1,
    direccion          VARCHAR(200)   NULL,
    alcaldia           VARCHAR(60)    NULL,
    fecha_publicacion  DATE           NOT NULL,
    fecha_cierre       DATE           NOT NULL,
    estatus            ENUM('abierta','cerrada') NOT NULL DEFAULT 'abierta',
    PRIMARY KEY (id_vacante),
    KEY ix_vacante_empresa (id_empresa),
    KEY ix_vacante_area (id_area),
    KEY ix_vacante_vigencia (estatus, fecha_cierre),
    KEY ix_vacante_alcaldia (alcaldia),
    CONSTRAINT fk_vacante_empresa FOREIGN KEY (id_empresa)
        REFERENCES empresa (id_empresa) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vacante_area FOREIGN KEY (id_area)
        REFERENCES area_trabajo (id_area) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT ck_vacante_sueldo CHECK (sueldo_max IS NULL OR sueldo_max >= sueldo_min),
    CONSTRAINT ck_vacante_plazas CHECK (num_plazas >= 1),
    CONSTRAINT ck_vacante_fechas CHECK (fecha_cierre >= fecha_publicacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS postulacion (
    id_postulacion      INT       NOT NULL AUTO_INCREMENT,
    id_vacante          INT       NOT NULL,
    id_alumno           INT       NOT NULL,
    fecha_postulacion   DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estatus             ENUM('enviada','vista','en proceso','aceptada','rechazada') NOT NULL DEFAULT 'enviada',
    mensaje             TEXT      NULL,
    PRIMARY KEY (id_postulacion),
    UNIQUE KEY uq_postulacion_vacante_alumno (id_vacante, id_alumno),
    KEY ix_postulacion_alumno (id_alumno),
    CONSTRAINT fk_postulacion_vacante FOREIGN KEY (id_vacante)
        REFERENCES vacante (id_vacante) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_postulacion_alumno FOREIGN KEY (id_alumno)
        REFERENCES alumno (id_alumno) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tablas de relación (muchos a muchos)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS alumno_habilidad (
    id_alumno     INT NOT NULL,
    id_habilidad  INT NOT NULL,
    PRIMARY KEY (id_alumno, id_habilidad),
    KEY ix_alumno_habilidad_hab (id_habilidad),
    CONSTRAINT fk_alumno_hab_alumno FOREIGN KEY (id_alumno)
        REFERENCES alumno (id_alumno) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_alumno_hab_hab FOREIGN KEY (id_habilidad)
        REFERENCES habilidad (id_habilidad) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vacante_carrera (
    id_vacante  INT NOT NULL,
    id_carrera  INT NOT NULL,
    PRIMARY KEY (id_vacante, id_carrera),
    KEY ix_vacante_carrera_carrera (id_carrera),
    CONSTRAINT fk_vacante_carrera_vacante FOREIGN KEY (id_vacante)
        REFERENCES vacante (id_vacante) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vacante_carrera_carrera FOREIGN KEY (id_carrera)
        REFERENCES carrera (id_carrera) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vacante_habilidad (
    id_vacante    INT NOT NULL,
    id_habilidad  INT NOT NULL,
    PRIMARY KEY (id_vacante, id_habilidad),
    KEY ix_vacante_habilidad_hab (id_habilidad),
    CONSTRAINT fk_vacante_hab_vacante FOREIGN KEY (id_vacante)
        REFERENCES vacante (id_vacante) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vacante_hab_hab FOREIGN KEY (id_habilidad)
        REFERENCES habilidad (id_habilidad) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
