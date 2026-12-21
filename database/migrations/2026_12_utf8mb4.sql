-- Convierte todas las tablas de utf8 (utf8mb3, 3 bytes por carácter) a utf8mb4 / utf8mb4_general_ci,
-- para admitir emoji y cualquier carácter de 4 bytes. general_ci es el equivalente de utf8_general_ci:
-- compara igual que antes, así que no cambia qué valores cuentan como duplicados en los índices UNIQUE.
--
-- ANTES DE APLICARLA: hacer un dump completo (la conversión reescribe cada tabla):
--   mysqldump -u root flowpos > flowpos_antes_utf8mb4.sql
--
-- El charset por defecto de la base no se puede fijar aquí porque el nombre no es fijo. Ejecutarlo a mano,
-- con el nombre real de la base (afecta solo a las tablas que se creen después):
--   ALTER DATABASE <nombre> CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
--
-- Reaplicarla es inocua: CONVERT a un charset que la tabla ya tiene no cambia datos ni esquema.
-- La lista de tablas es explícita y coincide con database/schema.sql.

SET FOREIGN_KEY_CHECKS=0;

ALTER TABLE empresa        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE sucursal       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE categoria      CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE permiso        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE rol            CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE cliente        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE producto       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE usuarios       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE rolpermiso     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE compra         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE detallecompra  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE venta          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE detalleventa   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE pagoventa      CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE sesionusuario  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE intento_login  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS=1;
