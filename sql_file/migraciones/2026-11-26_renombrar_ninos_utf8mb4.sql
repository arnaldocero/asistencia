-- PASO 1 de 2 (ejecutar ANTES de actualizar el código).
-- Renombra test_ninos -> ninos, pasa a utf8mb4 las tablas que seguían en latin1
-- y corrige tiene_diagnostico vacío.
--
-- NO es repetible: si se ejecuta dos veces, la primera línea falla (test_ninos ya
-- no existe) y phpMyAdmin se detiene ahí sin tocar nada más.
SET NAMES utf8mb4;

-- 1. La tabla vieja "ninos" (14 filas, no la usa el sistema) se guarda como
--    ninos_antigua, y test_ninos pasa a llamarse ninos. Las llaves foráneas de
--    asistencia, nino_diagnostico y pqr siguen a la tabla automáticamente.
RENAME TABLE ninos TO ninos_antigua, test_ninos TO ninos;

-- 2. tiene_diagnostico vacío ('') -> '0' (sin diagnóstico), antes de convertir
UPDATE ninos SET tiene_diagnostico = '0' WHERE tiene_diagnostico = '' OR tiene_diagnostico IS NULL;

-- 3. latin1 -> utf8mb4 (MySQL convierte el texto, las Ñ y tildes se conservan)
ALTER TABLE ninos CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE consecutivo CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE diagnosticos_neurodivergencia CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE nino_diagnostico CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- 4. Vista temporal con el nombre viejo: el código anterior sigue funcionando
--    hasta que se actualice el código (git pull). Luego se ejecuta el PASO 2.
CREATE OR REPLACE VIEW test_ninos AS SELECT * FROM ninos;
