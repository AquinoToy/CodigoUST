-- =====================================================================
-- CodigoUST · Reiniciar la base de datos
-- ¡CUIDADO! Borra las 13 tablas y todos sus datos.
-- Úsalo solo en desarrollo; después vuelve a cargar schema.sql, seed.sql
-- y (si quieres datos de prueba) seed_demo.sql.
--
--   mariadb -u USUARIO -p NOMBRE_DE_LA_BASE < datos/reiniciar.sql
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS vacante_habilidad;
DROP TABLE IF EXISTS vacante_carrera;
DROP TABLE IF EXISTS alumno_habilidad;
DROP TABLE IF EXISTS postulacion;
DROP TABLE IF EXISTS vacante;
DROP TABLE IF EXISTS empresa;
DROP TABLE IF EXISTS alumno;
DROP TABLE IF EXISTS usuario;
DROP TABLE IF EXISTS carrera_area;
DROP TABLE IF EXISTS habilidad;
DROP TABLE IF EXISTS area_trabajo;
DROP TABLE IF EXISTS carrera;
DROP TABLE IF EXISTS escuela;

SET FOREIGN_KEY_CHECKS = 1;
