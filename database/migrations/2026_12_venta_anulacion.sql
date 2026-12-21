-- Migración: la venta anulada guarda quién la anuló, cuándo y por qué.
-- Idempotente: puede correrse N veces sin error (MariaDB 10.4+).
--
-- Las ventas anuladas antes de esta migración quedan con NULL en las tres columnas:
-- no hay forma de reconstruir esos datos y la vista los muestra como "No registrado".

ALTER TABLE venta ADD COLUMN IF NOT EXISTS idusuario_anula int DEFAULT NULL;
ALTER TABLE venta ADD COLUMN IF NOT EXISTS fecha_anulacion datetime DEFAULT NULL;
ALTER TABLE venta ADD COLUMN IF NOT EXISTS motivo_anulacion varchar(255) DEFAULT NULL;
ALTER TABLE venta ADD INDEX IF NOT EXISTS idx_venta_usuario_anula (idusuario_anula);
ALTER TABLE venta ADD FOREIGN KEY IF NOT EXISTS fk_venta_usuario_anula (idusuario_anula) REFERENCES usuarios (idusuario);
