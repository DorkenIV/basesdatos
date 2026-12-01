-- Ejecutar SOLO si ya tienes la base de datos "univerxo" creada (no hace falta si importas univerxo.sql nuevo).
-- Agrega la columna que permite archivar materias sin borrarlas.
USE univerxo;
ALTER TABLE materias ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER prerrequisitos;
