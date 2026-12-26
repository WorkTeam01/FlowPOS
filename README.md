<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/img/logo_flowpos_horizontal_blanco.svg">
  <source media="(prefers-color-scheme: light)" srcset="public/img/logo_flowpos_horizontal.svg">
  <img src="public/img/logo_flowpos_horizontal_neutro.svg" alt="FlowPOS" width="360">
</picture>

# FlowPOS

Punto de venta e inventario web, open source, construido con PHP, MariaDB y AdminLTE.

Base reutilizable para proyectos de punto de venta y referencia de una arquitectura MVC clásica, sin framework.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![MariaDB/MySQL](https://img.shields.io/badge/DB-MariaDB%20%7C%20MySQL-003545?logo=mariadb&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)
![Status](https://img.shields.io/badge/status-active-success)

[Funcionalidades](#funcionalidades) · [Capturas](#capturas) · [Instalación](#instalación) · [Pruebas](#pruebas-y-análisis-estático) · [Seguridad](#seguridad) · [Contribuir](#contribuir)

</div>

## Funcionalidades

| Módulo               | Qué incluye                                                                                                                                                                                                                                                                                           |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Ventas**           | Registro con detalle por ítems y pago único o mixto (efectivo, tarjeta, QR, transferencia). Anulación con motivo obligatorio que revierte el stock y registra quién, cuándo y por qué. Comprobante PDF sin valor fiscal. El historial muestra por defecto los últimos 30 días, con filtro por fechas. |
| **Compras**          | Ingreso de mercadería con actualización de stock y cancelación que revierte el stock de forma segura.                                                                                                                                                                                                 |
| **Inventario**       | Productos con categorías, precios, stock mínimo y máximo, y descuento de stock atómico (sin stock negativo por ventas simultáneas).                                                                                                                                                                   |
| **Clientes**         | Registro de clientes con historial de compras.                                                                                                                                                                                                                                                        |
| **Organización**     | Empresa y sucursales; cada venta conserva la sucursal en la que se hizo.                                                                                                                                                                                                                              |
| **Usuarios y roles** | Roles con matriz de permisos por módulo, dashboard propio por rol (administrador, supervisor, vendedor) y reglas que impiden dejar el sistema sin administrador.                                                                                                                                      |
| **Sesiones**         | Auditoría de inicios de sesión y cierre remoto de sesiones por un administrador.                                                                                                                                                                                                                      |
| **Reportes**         | Tablas con exportación a PDF, Excel, CSV, copia e impresión.                                                                                                                                                                                                                                          |

## Stack técnico

| Capa       | Tecnologías                                                                 |
| ---------- | --------------------------------------------------------------------------- |
| Backend    | PHP 8.3+, MariaDB/MySQL, PDO                                                |
| Frontend   | Bootstrap 4, AdminLTE 3, jQuery, Chart.js, DataTables, Select2, SweetAlert2 |
| Librerías  | TCPDF, FontAwesome, Moment.js                                               |
| Desarrollo | PHPStan y php-parallel-lint (Composer, solo `require-dev`), GitHub Actions  |

Las dependencias de ejecución van incluidas en `libs/` y `public/`: no hay paso de compilación.

## Capturas

### Dashboard

Métricas de ventas e inventario para el seguimiento operativo.

![Dashboard](./docs/screenshots/dashboard.png)

### Ventas

Registro de ventas con detalle de productos y métodos de pago.

![Ventas](./docs/screenshots/ventas.png)

### Productos

Catálogo, categorías, precios y control de stock.

![Productos](./docs/screenshots/productos.png)

## Instalación

### Requisitos

- Apache 2.4+ con `mod_rewrite` y `mod_headers`
- PHP 8.3+ con las extensiones `pdo_mysql`, `gd`, `mbstring`, `zip` y `curl`
- MariaDB 10.4+ o MySQL 5.7+ (las migraciones incrementales usan sintaxis de MariaDB, como `IF NOT EXISTS`)
- XAMPP o LAMP (recomendado en local)

### 1. Clonar el repositorio

```bash
git clone <URL_DEL_REPOSITORIO>
cd FlowPOS
```

### 2. Configurar el entorno

```bash
cp .env.example .env
```

| Variable       | Descripción                                           | Ejemplo                     |
| -------------- | ----------------------------------------------------- | --------------------------- |
| `APP_NAME`     | Nombre visible de la aplicación                       | `FlowPOS`                   |
| `APP_VERSION`  | Versión vigente; también versiona los assets JS y CSS | `1.5.0`                     |
| `APP_CURRENCY` | Símbolo de moneda                                     | `Bs`, `$`, `€`, `S/`        |
| `APP_URL`      | URL base, debe terminar en `/`                        | `http://localhost/FlowPOS/` |
| `TIMEZONE`     | Zona horaria                                          | `America/La_Paz`            |
| `DB_HOST`      | Servidor de base de datos                             | `localhost`                 |
| `DB_NAME`      | Nombre de la base                                     | `flowpos`                   |
| `DB_USER`      | Usuario de la base                                    | `root`                      |
| `DB_PASS`      | Contraseña de la base                                 | (vacía en XAMPP)            |
| `DB_CHARSET`   | Charset de la conexión (`utf8mb4` si falta)           | `utf8mb4`                   |
| `DEBUG`        | Muestra errores en pantalla; `true` solo en local     | `false`                     |

### 3. Crear la base e importar el esquema

```bash
mysql -u root -e "CREATE DATABASE flowpos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root flowpos < database/schema.sql
```

`schema.sql` ya incluye los roles, el catálogo de permisos y su asignación inicial, así que se puede iniciar sesión sin más pasos.

### 4. Datos de demostración (opcional)

```bash
mysql -u root flowpos < database/seed.sql
```

| Usuario               | Rol           | Clave      |
| --------------------- | ------------- | ---------- |
| `admin@demo.com`      | Administrador | `admin123` |
| `supervisor@demo.com` | Supervisor    | `admin123` |
| `vendedor@demo.com`   | Vendedor      | `admin123` |

> **Advertencia:** estas cuentas tienen una clave pública y conocida. Úsalas solo en desarrollo local; en una instalación real no importes el seed, o cambia sus claves o elimínalas.

### 5. Permisos de escritura para las subidas

```bash
chmod 777 public/uploads/ public/uploads/productos/ public/uploads/usuarios/ public/uploads/empresas/
```

La ejecución de scripts dentro de `public/uploads/` está bloqueada por su propio `.htaccess`.

### 6. Iniciar y abrir

```bash
sudo /opt/lampp/lampp start
```

Abre `http://localhost/FlowPOS/`.

### Actualizar una instalación existente

1. Haz un dump de la base y confirma los [requisitos](#requisitos): desde 1.5.0 se necesitan PHP 8.3+ y la extensión `curl`.
2. Aplica en orden alfabético las migraciones de `database/migrations/` que aún no tengas; todas son idempotentes. `database/migrations/legacy/` solo sirve para bases anteriores a 1.2.0.
3. Sube `APP_VERSION` en `.env`: los JS y CSS se sirven con `?v=APP_VERSION` y, sin el cambio, el navegador conserva la copia anterior.

Cada versión indica en [`CHANGELOG.md`](./CHANGELOG.md) qué migraciones requiere.

## Pruebas y análisis estático

Los tests son scripts PHP que corren contra la base `flowpos_test`, que `php tests/run.php` recrea desde `database/schema.sql` en cada corrida; nunca tocan tus datos reales.

```bash
composer install                   # herramientas de desarrollo (PHPStan y parallel-lint)
php tests/run.php                  # todos los tests, guard de escape, lint y PHPStan
php tests/VentaStockTest.php       # un test suelto (requiere que run.php haya creado flowpos_test)
```

`run.php` falla si un test no corre, no imprime `OK`, reporta una falla o provoca una deprecación de PHP. PHPStan usa el nivel 1 con un baseline de hallazgos heredados que solo puede bajar. El mismo comando corre en CI (GitHub Actions) con PHP 8.3 y 8.4.

## Arquitectura

MVC propio, sin router: las vistas y los controladores se incluyen directamente con `require`.

```text
FlowPOS/
├── index.php           # entrada autenticada; despacha el dashboard según el rol
├── config/             # carga de .env, configuración y conexión PDO (Singleton)
├── models/             # acceso a datos, una clase por entidad
├── controllers/        # clases y scripts de acción por módulo
├── services/           # autorización, imágenes, rate limiting, sesiones, rangos de fechas
├── views/              # vistas por módulo y layouts compartidos
├── public/             # JS por módulo, CSS, imágenes, AdminLTE y subidas
├── libs/               # TCPDF
├── database/           # schema.sql, seed.sql y migrations/ (legacy/ = anteriores a 1.2.0)
├── docs/               # identidad visual y capturas
├── scripts/            # herramientas CLI, p. ej. check-escape.php
├── tests/              # tests de caracterización y run.php
└── tools/              # herramientas de desarrollo
```

El `.htaccess` raíz bloquea por HTTP `.env`, los `*.md` y `*.sql`, y los directorios `.git`, `.github`, `database`, `docs`, `libs`, `scripts`, `tests`, `tools` y `vendor`.

Las convenciones del proyecto (autorización, CSRF, escape de salida, fechas, stock y errores conocidos) están en [`CLAUDE.md`](./CLAUDE.md).

## Modelo de acceso

- **Administrador**: acceso total.
- **Supervisor**: operación y control.
- **Vendedor**: flujo de venta y consulta; no anula ventas.

Los permisos se asignan por rol en la matriz rol×permiso (`views/roles/permisos.php`), no por usuario. Las restricciones de una sola acción, como anular una venta, se aplican además con una comprobación en el servidor, de modo que un POST directo no evade lo que la vista oculta.

## Seguridad

- **Autorización en servidor**: cada vista y cada endpoint de escritura comprueba el permiso del módulo; un test (`GuardEndpointsTest`) falla si un endpoint nuevo no lo hace.
- **CSRF** en todos los formularios y endpoints de escritura.
- **XSS**: los datos se guardan crudos y se escapan en cada salida (`e()` en PHP, `escapeHtml()` en JS); `scripts/check-escape.php` detecta una salida sin escapar.
- **Login**: límite de intentos por cuenta e IP, mensajes que no revelan si la cuenta existe y contraseña mínima de 8 caracteres.
- **Sesiones**: cookie `HttpOnly`, `SameSite=Lax` y `Secure` cuando `APP_URL` es HTTPS; revocación remota con token y validación en cada request.
- **Cabeceras**: `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`.
- **Errores**: la base de datos nunca muestra su detalle al usuario; `DEBUG=false` por defecto.

Antes de un despliegue real:

- Usa HTTPS y credenciales de base de datos robustas.
- No importes `seed.sql` ni dejes las cuentas demo.
- Mantén `DEBUG=false` y no publiques `.env`.
- Tras copiar el proyecto, comprueba que `curl -I <URL>/.env` devuelve 403.

El historial de correcciones de seguridad y accesibilidad está en [`CHANGELOG.md`](./CHANGELOG.md).

## Identidad visual

Logo, iconos para móvil y reglas de uso en [`docs/identidad-visual.md`](docs/identidad-visual.md); los archivos están en `public/img/`.

## Contribuir

Las contribuciones son bienvenidas. Lee primero [`CONTRIBUTING.md`](./CONTRIBUTING.md) y, para cambios grandes, abre un issue antes del PR. Todo cambio debe dejar `php tests/run.php` en verde.

## Licencia

Distribuido bajo la licencia MIT. Ver [`LICENSE`](./LICENSE).

<div align="center">

---

Hecho con PHP y MariaDB para la comunidad open source.

</div>
