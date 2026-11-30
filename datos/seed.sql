-- =====================================================================
-- CodigoUST · Datos base (catálogos)
-- Escuela CICS-UST, carrera de Psicología, áreas de trabajo y la lista
-- cerrada de 23 habilidades. Estos datos SÍ van en producción.
--
-- Orden de carga:  1) schema.sql   2) seed.sql   3) seed_demo.sql (opcional)
--   mariadb -u USUARIO -p NOMBRE_DE_LA_BASE < datos/seed.sql
--
-- Es seguro ejecutarlo varias veces (INSERT IGNORE sobre llaves únicas).
--
-- Para añadir otra carrera: inserta una fila en `carrera` y sus filas en
-- `carrera_area`; el sistema la ofrecerá solo en los registros y en las
-- vacantes, sin cambiar el código (no hay pantalla de administración).
-- =====================================================================

SET NAMES utf8mb4;

-- Escuela ---------------------------------------------------------------
INSERT IGNORE INTO escuela (nombre, siglas, direccion, alcaldia, codigo_postal, telefono, sitio_web)
VALUES (
    'Centro Interdisciplinario de Ciencias de la Salud, Unidad Santo Tomás',
    'CICS-UST',
    'Av. de los Maestros s/n, Col. Santo Tomás',
    'Miguel Hidalgo',
    '11340',
    NULL,
    'https://cics-sto.ipn.mx'
);

-- Carrera ---------------------------------------------------------------
INSERT IGNORE INTO carrera
    (id_escuela, nombre, descripcion, requisitos_ingreso, perfil_ingreso, perfil_egreso,
     duracion_semestres, creditos_totales, activa)
SELECT
    e.id_escuela,
    'Psicología',
    'Licenciatura en Psicología del CICS-UST, Instituto Politécnico Nacional.',
    'Los que establece la convocatoria de nuevo ingreso del IPN; se detallan en el manual de nuevo ingreso del CICS-UST.',
    'Saberes del nivel medio superior en ciencias sociales, ciencias experimentales, matemáticas y comunicación; resolución de problemas, trabajo en equipo, expresión oral, lectura y redacción en español, comprensión de lectura en inglés y computación.',
    'Evalúa, promueve el bienestar, previene y trata alteraciones psicológicas e investiga el comportamiento humano en los campos clínico, educativo y laboral o de las organizaciones, a nivel individual, grupal y comunitario.',
    NULL,
    NULL,
    1
FROM escuela e
WHERE e.siglas = 'CICS-UST';

-- Áreas de trabajo ------------------------------------------------------
INSERT IGNORE INTO area_trabajo (nombre, descripcion) VALUES
    ('Clínica', 'Evaluación, diagnóstico y tratamiento psicológico, individual o grupal, en consultorios, hospitales y organizaciones de la sociedad civil.'),
    ('Educativa', 'Atención psicológica y psicopedagógica en escuelas: desarrollo infantil, orientación a familias y docentes, programas de bienestar.'),
    ('Laboral y organizacional', 'Reclutamiento y selección, desarrollo organizacional, capacitación y clima laboral en empresas e instituciones.');

INSERT IGNORE INTO carrera_area (id_carrera, id_area)
SELECT c.id_carrera, a.id_area
FROM carrera c
JOIN area_trabajo a
WHERE c.nombre = 'Psicología';

-- Habilidades (lista cerrada, opción múltiple) --------------------------
INSERT IGNORE INTO habilidad (nombre, tipo, grupo) VALUES
    -- Clínica
    ('Evaluación, diagnóstico y tratamiento psicoterapéutico', 'Técnica', 'Clínica'),
    ('Terapia cognitivo-conductual (TCC)',                      'Técnica', 'Clínica'),
    ('Terapia de duelo',                                        'Técnica', 'Clínica'),
    ('Psicoterapia con niños y adolescentes',                   'Técnica', 'Clínica'),
    ('Psicoterapia con adultos',                                'Técnica', 'Clínica'),
    ('Atención a pacientes psiquiátricos',                      'Técnica', 'Clínica'),
    ('Intervención en trauma psicológico y violencia',          'Técnica', 'Clínica'),
    ('Manejo de adicciones',                                    'Técnica', 'Clínica'),
    ('Atención psicológica telefónica',                         'Técnica', 'Clínica'),
    -- Educativa
    ('Psicología infantil y desarrollo en la primera infancia', 'Técnica', 'Educativa'),
    ('Orientación a madres, padres y personal educativo',       'Técnica', 'Educativa'),
    ('Talleres y escuela para padres',                          'Técnica', 'Educativa'),
    ('Evaluación psicopedagógica e informes de avance',         'Técnica', 'Educativa'),
    ('Programas de bienestar y salud emocional',                'Técnica', 'Educativa'),
    -- Organizacional
    ('Reclutamiento y selección de personal',                   'Técnica', 'Organizacional'),
    ('Desarrollo organizacional',                               'Técnica', 'Organizacional'),
    ('Evaluación del desempeño y clima laboral',                'Técnica', 'Organizacional'),
    ('Capacitación y cultura organizacional',                   'Técnica', 'Organizacional'),
    -- General
    ('Aplicación de pruebas psicométricas y evaluaciones psicológicas', 'Técnica', 'General'),
    ('Manejo ético de expedientes y casos clínicos',            'Técnica', 'General'),
    ('Inglés',                                                  'Idioma',  'General'),
    ('Trabajo en equipo',                                       'Blanda',  'General'),
    ('Responsabilidad y criterio clínico',                      'Blanda',  'General');
