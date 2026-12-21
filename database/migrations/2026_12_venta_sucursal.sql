-- Migración: la venta guarda la sucursal en la que se registró.
-- Idempotente: puede correrse N veces sin error (MariaDB 10.4+).
--
-- Antes la sucursal del recibo se tomaba de la sucursal actual del vendedor, así que cambiaba
-- si el vendedor se mudaba de sucursal y no se podía reportar por sucursal.

ALTER TABLE venta ADD COLUMN IF NOT EXISTS idsucursal int DEFAULT NULL;
ALTER TABLE venta ADD INDEX IF NOT EXISTS idx_venta_sucursal (idsucursal);
ALTER TABLE venta ADD FOREIGN KEY IF NOT EXISTS fk_venta_sucursal (idsucursal) REFERENCES sucursal (idsucursal);

-- Ventas anteriores: se desconoce la sucursal original, así que se usa la sucursal ACTUAL del
-- vendedor, la mejor aproximación disponible. Solo rellena las que aún no tienen sucursal.
UPDATE venta v
JOIN usuarios u ON u.idusuario = v.idusuario
SET v.idsucursal = u.idsucursal
WHERE v.idsucursal IS NULL;
