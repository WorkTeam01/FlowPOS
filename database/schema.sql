-- Cada tabla declara utf8mb4 / utf8mb4_general_ci de forma explícita, sin depender del charset por defecto
-- del servidor. La base se crea aparte: CREATE DATABASE flowpos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
-- Primero creamos las tablas que no tienen dependencias
CREATE TABLE empresa (
  idempresa int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(255) NOT NULL,
  nit varchar(20) NOT NULL,
  direccion varchar(255) NOT NULL,
  telefono varchar(20) NOT NULL,
  email varchar(255) NOT NULL CHECK (email LIKE '%@%.%'),
  imagen varchar(255) NOT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE sucursal (
  idsucursal int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(255) NOT NULL,
  idempresa int DEFAULT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  FOREIGN KEY (idempresa) REFERENCES empresa(idempresa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE categoria (
  idcategoria int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(255) NOT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE permiso (
  idpermiso int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(255) NOT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  -- Mismo nombre que crea la migración 2026_12_permiso_nombre_unico.sql
  UNIQUE KEY uq_permiso_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE rol (
  idrol int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(50) NOT NULL,
  descripcion varchar(255) DEFAULT NULL,
  es_sistema tinyint(1) NOT NULL DEFAULT 0,
  es_admin tinyint(1) NOT NULL DEFAULT 0,
  dashboard varchar(64) NOT NULL DEFAULT 'dashboard_general.php',
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  UNIQUE KEY uk_rol_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE cliente (
  idcliente int PRIMARY KEY AUTO_INCREMENT,
  nombres varchar(255) NOT NULL,
  apellidopaterno varchar(255) NOT NULL,
  apellidomaterno varchar(255),
  tipodocumento varchar(20) NOT NULL,
  numdocumento varchar(20) NOT NULL,
  genero varchar(20) NOT NULL,
  direccion varchar(255) DEFAULT NULL,
  celular varchar(15) DEFAULT NULL,
  email varchar(255) DEFAULT NULL CHECK (email IS NULL OR email LIKE '%@%.%'),
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  UNIQUE KEY (tipodocumento, numdocumento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE producto (
  idproducto int PRIMARY KEY AUTO_INCREMENT,
  codigo varchar(255) NOT NULL,
  imagen varchar(255),
  nombre varchar(255) NOT NULL,
  descripcion varchar(255),
  stock int NOT NULL DEFAULT 0,
  stockminimo int NOT NULL,
  stockmaximo int NOT NULL,
  preciocompra decimal(10,2) NOT NULL,
  precioventa decimal(10,2) NOT NULL,
  idcategoria int DEFAULT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  FOREIGN KEY (idcategoria) REFERENCES categoria(idcategoria),
  UNIQUE KEY (codigo),
  CHECK (stock >= 0),
  CHECK (stockminimo >= 0),
  CHECK (stockmaximo >= stockminimo),
  CHECK (precioventa >= preciocompra)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE usuarios (
  idusuario int PRIMARY KEY AUTO_INCREMENT,
  nombre varchar(255) NOT NULL,
  apellidopaterno varchar(255) NOT NULL,
  apellidomaterno varchar(255) DEFAULT NULL,
  tipodocumento varchar(20) NOT NULL,
  numdocumento varchar(20) NOT NULL,
  direccion varchar(255) DEFAULT NULL,
  telefono varchar(15) DEFAULT NULL,
  correo varchar(255) DEFAULT NULL,
  idrol int NOT NULL,
  clave varchar(255) NOT NULL,
  imagen varchar(255),
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  idsucursal int,
  FOREIGN KEY (idsucursal) REFERENCES sucursal(idsucursal),
  FOREIGN KEY (idrol) REFERENCES rol(idrol),
  UNIQUE KEY (correo),
  UNIQUE KEY (tipodocumento, numdocumento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ahora creamos las tablas que dependen de las anteriores
CREATE TABLE rolpermiso (
  idrolpermiso int PRIMARY KEY AUTO_INCREMENT,
  idrol int NOT NULL,
  idpermiso int NOT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (idrol) REFERENCES rol(idrol) ON DELETE CASCADE,
  FOREIGN KEY (idpermiso) REFERENCES permiso(idpermiso) ON DELETE CASCADE,
  UNIQUE KEY uk_rol_permiso (idrol, idpermiso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE compra (
  idcompra int PRIMARY KEY AUTO_INCREMENT,
  idusuario int NOT NULL,
  fechacompra datetime NOT NULL,
  observaciones text DEFAULT NULL,
  totalcompra decimal(11,2) DEFAULT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  FOREIGN KEY (idusuario) REFERENCES usuarios(idusuario),
  KEY idx_compra_estado_fecha (estado, fechacompra)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE detallecompra (
  iddetallecompra int PRIMARY KEY AUTO_INCREMENT,
  idcompra int DEFAULT NULL,
  idproducto int DEFAULT NULL,
  cantidad int NOT NULL,
  preciocompra decimal(10,2) NOT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (idcompra) REFERENCES compra(idcompra),
  FOREIGN KEY (idproducto) REFERENCES producto(idproducto),
  CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE venta (
  idventa int PRIMARY KEY AUTO_INCREMENT,
  idcliente int DEFAULT NULL,
  idusuario int DEFAULT NULL,
  totalventa decimal(11,2) DEFAULT NULL,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  observacion varchar(255) DEFAULT NULL,
  idusuario_anula int DEFAULT NULL,
  fecha_anulacion DATETIME DEFAULT NULL,
  motivo_anulacion varchar(255) DEFAULT NULL,
  idsucursal int DEFAULT NULL,
  FOREIGN KEY (idcliente) REFERENCES cliente(idcliente),
  FOREIGN KEY (idusuario) REFERENCES usuarios(idusuario),
  KEY idx_venta_estado_fecha (estado, fechacreacion),
  KEY idx_venta_sucursal (idsucursal),
  KEY idx_venta_usuario_anula (idusuario_anula),
  CONSTRAINT fk_venta_sucursal FOREIGN KEY (idsucursal) REFERENCES sucursal(idsucursal),
  CONSTRAINT fk_venta_usuario_anula FOREIGN KEY (idusuario_anula) REFERENCES usuarios(idusuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE detalleventa (
  iddetalleventa int PRIMARY KEY AUTO_INCREMENT,
  idventa int DEFAULT NULL,
  idproducto int DEFAULT NULL,
  cantidad int NOT NULL,
  precioventa decimal(10,2) NOT NULL,
  descuento decimal(10,2) NOT NULL DEFAULT 0.00,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  FOREIGN KEY (idventa) REFERENCES venta(idventa),
  FOREIGN KEY (idproducto) REFERENCES producto(idproducto),
  CHECK (cantidad > 0),
  CHECK (descuento >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pagoventa (
  idpagoventa int PRIMARY KEY AUTO_INCREMENT,
  idventa int NOT NULL,
  metodopago VARCHAR(20) NOT NULL CHECK (metodopago IN ('efectivo', 'tarjeta', 'qr', 'transferencia')),
  monto DECIMAL(11,2) NOT NULL,
  pagorecibido DECIMAL(11,2) DEFAULT 0.00,
  cambio DECIMAL(11,2) DEFAULT 0.00,
  fechacreacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fechaactualizacion DATETIME ON UPDATE CURRENT_TIMESTAMP,
  estado tinyint(1) DEFAULT 1,
  FOREIGN KEY (idventa) REFERENCES venta(idventa),
  CHECK (monto >= 0),
  CHECK (pagorecibido >= 0),
  CHECK (cambio >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE sesionusuario (
  idsesion int PRIMARY KEY AUTO_INCREMENT,
  idusuario int NOT NULL,
  horaingreso DATETIME DEFAULT CURRENT_TIMESTAMP,
  horasalida DATETIME DEFAULT NULL,
  ipusuario VARCHAR(50) DEFAULT NULL,
  navegador VARCHAR(255) DEFAULT NULL,
  estado tinyint(1) DEFAULT 1, -- 1=Conectado, 0=Desconectado
  token_hash char(64) DEFAULT NULL, -- SHA-256 del token de revocación (el token en claro vive solo en la sesión PHP)
  motivo_cierre varchar(20) DEFAULT NULL, -- logout|timeout|security|admin_row|admin_user|migration|password_change
  FOREIGN KEY (idusuario) REFERENCES usuarios(idusuario),
  UNIQUE KEY uq_sesionusuario_token (token_hash),
  KEY idx_sesionusuario_usuario_estado (idusuario, estado),
  KEY idx_sesionusuario_horaingreso (horaingreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE intento_login (
  idintento    int PRIMARY KEY AUTO_INCREMENT,
  identificador varchar(255) DEFAULT NULL,
  ip           varchar(45) NOT NULL,
  exito        tinyint(1) NOT NULL DEFAULT 0,
  fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_intento_ip_fecha (ip, fecha),
  INDEX idx_intento_ident_fecha (identificador, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Datos de sistema que la aplicación necesita para iniciar sesión: roles,
-- catálogo de permisos (los nombres son un contrato con el código) y la
-- asignación inicial rol↔permiso.
INSERT INTO rol (idrol, nombre, descripcion, es_sistema, es_admin, dashboard) VALUES
(1, 'administrador', 'Acceso total al sistema', 1, 1, 'dashboard.php'),
(2, 'supervisor', 'Supervisa vendedores y operaciones', 1, 0, 'dashboard_supervisor.php'),
(3, 'vendedor', 'Registra ventas y clientes', 1, 0, 'dashboard_vendedor.php');

INSERT INTO permiso (nombre) VALUES
('perfil'), ('ventas'), ('clientes'), ('productos'), ('categorias'), ('compras'),
('empresa'), ('sucursales'), ('usuarios'), ('permisos'), ('sesiones'),
('dashboard_supervisor'), ('dashboard_vendedor');

INSERT INTO rolpermiso (idrol, idpermiso)
SELECT 1, idpermiso FROM permiso;

INSERT INTO rolpermiso (idrol, idpermiso)
SELECT 2, idpermiso FROM permiso
WHERE nombre IN ('perfil','ventas','clientes','productos','categorias','compras','sesiones','dashboard_supervisor');

INSERT INTO rolpermiso (idrol, idpermiso)
SELECT 3, idpermiso FROM permiso
WHERE nombre IN ('perfil','ventas','clientes','dashboard_vendedor');
