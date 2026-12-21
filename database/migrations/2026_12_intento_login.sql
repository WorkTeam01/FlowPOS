-- Migración: tabla `intento_login` del rate limiting de login (RateLimiterService).
-- Idempotente: puede correrse N veces sin error ni duplicar datos.
--
-- Las instalaciones anteriores a 1.2.12 no la tienen: solo existía en schema.sql, sin
-- migración que la creara, y sin ella el login por cuenta/IP no puede registrar intentos.

CREATE TABLE IF NOT EXISTS intento_login (
  idintento    int PRIMARY KEY AUTO_INCREMENT,
  identificador varchar(255) DEFAULT NULL,
  ip           varchar(45) NOT NULL,
  exito        tinyint(1) NOT NULL DEFAULT 0,
  fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_intento_ip_fecha (ip, fecha),
  INDEX idx_intento_ident_fecha (identificador, fecha)
);
