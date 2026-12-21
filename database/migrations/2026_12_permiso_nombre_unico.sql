-- permiso.nombre es un contrato con el código (tienePermisoNombre busca por nombre literal):
-- un nombre repetido haría ambiguo el resultado, así que debe ser único.
--
-- ANTES de aplicar, detectar duplicados (debe devolver 0 filas):
--   SELECT nombre, COUNT(*) AS n, GROUP_CONCAT(idpermiso) AS ids
--   FROM permiso GROUP BY nombre HAVING COUNT(*) > 1;
-- Si devuelve filas, resolverlas a mano primero (reasignar los rolpermiso al idpermiso
-- que se conserva y borrar el repetido); mientras haya duplicados el índice no se crea
-- y esta migración falla sin tocar datos.
--
-- Idempotente: CREATE UNIQUE INDEX IF NOT EXISTS es nativo de MariaDB (10.1.4+), y no hace
-- nada si el índice ya existe. No usar en MySQL, que no admite IF NOT EXISTS aquí.

CREATE UNIQUE INDEX IF NOT EXISTS uq_permiso_nombre ON permiso (nombre);
