# Changelog

Todos los cambios importantes de este proyecto se documentan en este archivo.

Este formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el versionado sigue [Semantic Versioning](https://semver.org/lang/es/).

## [Unreleased]

## [1.5.0] - 2026-12-26

### Added

- **Soporte de PHP 8.4**: el CI prueba 8.3 y 8.4, y una deprecación hace fallar los tests.
- **Tests nuevos**: generación del recibo PDF (`ReciboPdfTest`) y coste de las contraseñas (`ClaveCostoTest`).

### Changed

- **TCPDF 6.7.5 → 6.11.4**: compatible con PHP 8.4. Requiere la extensión `curl`; ya no se incluyen sus carpetas `examples/` y `tools/`.
- PHPStan 2.4.0 → 2.4.1.
- **PHP 8.3 como mínimo** (antes 8.2, que deja de recibir parches de seguridad el 2026-12-31).

### Security

- **Coste de bcrypt fijo en 12** (`Usuario::CLAVE_COSTO`), incluido el hash descartable del login, para que PHP 8.4 no permita distinguir cuentas existentes por el tiempo de respuesta. Los hashes antiguos se renuevan al iniciar sesión y, mientras tanto, un intento fallido contra ellos tarda lo mismo que contra una cuenta inexistente.
- La actualización de TCPDF incorpora las correcciones de CVE-2024-51058, CVE-2024-56519, CVE-2024-56521, CVE-2024-56522 y CVE-2024-56527.

## [1.4.0] - 2026-12-21

### Added

- **Anulación de ventas con motivo**: `Venta::anular()` guarda quién anula, cuándo y por qué (`idusuario_anula`, `fecha_anulacion`, `motivo_anulacion`; motivo obligatorio de hasta 255 caracteres). El `SweetAlert` de anular pide el motivo y `views/ventas/show.php` lo muestra (las anuladas antes dicen "No registrado"). Las barreras (permiso del módulo, rol, propiedad, motivo) viven en `VentaController::anularComo()`. Migración `2026_12_venta_anulacion.sql`.
- **Sucursal fija en la venta**: `venta.idsucursal` se guarda al vender y el recibo usa esa sucursal; las ventas anteriores toman la sucursal actual del vendedor como mejor aproximación. Migración `2026_12_venta_sucursal.sql`.
- **Rango de fechas en los listados de ventas y compras**: por defecto los últimos 30 días, con filtro desde/hasta y "Ver todo" (`services/RangoFechas.php`). Con 50.000 ventas la consulta pasó de ~294 ms a ~13 ms al usar el índice `(estado, fechacreacion)`.
- **Herramientas de desarrollo con Composer** (`require-dev`: PHPStan y php-parallel-lint; `vendor/` ignorado y bloqueado por `.htaccess`), **CI** en GitHub Actions (PHP 8.2 y 8.3 con MariaDB) y **Dependabot** para composer y las actions.
- **Tests nuevos**: guardas de roles (`RolGuardsTest`), anulación (`VentaAnularTest`), stock al editar productos (`ProductoStockTest`), dashboard de los roles (`PermisoDashboardTest`), política de contraseña (`ClavePoliticaTest`), cookie de sesión (`SesionCookieTest`), charset (`CharsetTest`), migraciones reproducibles (`MigracionesTest`) y rango de los listados (`ListadoRangoTest`).
- **Cabeceras de seguridad** `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy` en el `.htaccess` raíz.

### Changed

- **`php tests/run.php` ya no da falsos verdes**: recrea `flowpos_test` desde `database/schema.sql` en cada corrida (nunca clona `flowpos`), falla si un test no corre o no imprime `OK`, y suma el lint. Sin `.env`, la carga termina con código 1.
- **`GuardEndpointsTest`** exige también control de permiso en todo endpoint de escritura (excepciones por diseño: login, logout y cambio de clave del perfil).
- **Contraseña mínima de 8 caracteres** (`Usuario::CLAVE_MIN_LONGITUD`), validada en servidor y mostrada en los formularios.
- **Un solo cargador de `.env`** (`config/env.php`), que también aplica `DEBUG`: `display_errors` solo con `DEBUG=true`. La cookie de sesión lleva `Secure` cuando `APP_URL` es HTTPS.
- **Todas las tablas pasan a `utf8mb4` / `utf8mb4_general_ci`** (`schema.sql` lo declara por tabla; `DB_CHARSET` por defecto `utf8mb4`). Migración `2026_12_utf8mb4.sql`.
- **Migraciones reproducibles**: `2026_08_rbac.sql` pasa a `database/migrations/legacy/`, se agrega `2026_12_intento_login.sql` y `2026_09_sesiones_revocacion.sql` ya no cierra de nuevo las sesiones abiertas al reaplicarse.
- `Rol::DASHBOARDS` es la única lista de dashboards válidos y se valida al guardar un rol.
- `database/seed.sql`, README y CONTRIBUTING avisan de que las cuentas demo son solo para desarrollo local.
- Código sin uso eliminado: `Cliente::buscar()`, `Producto::getByCategoria()`, `Producto::actualizarStock()`, `ProductoController::obtenerStockBajo()` y `ProductoController::obtenerPorCategoria()`.

### Fixed

- **Editar el stock de un producto con el formulario abierto** podía dejarlo negativo; el ajuste se aplica de forma atómica y, si ya no alcanza, avisa que el stock cambió.
- **Permisos duplicados por nombre**: `permiso.nombre` es único (`uq_permiso_nombre`, migración `2026_12_permiso_nombre_unico.sql`).
- **Imágenes sin escapar** en `header`, productos, usuarios y sesiones: ahora salen con `e()` y `scripts/check-escape.php` ya no trata `imagen` como clave segura.
- Guardas de roles cubiertas por test: último rol administrador, desactivar o eliminar un rol con usuarios, eliminar un rol de sistema y editar los permisos del propio rol.

### Migraciones a aplicar sobre una base existente

Haz un dump antes y aplica en este orden (todas idempotentes): `2026_12_permiso_nombre_unico.sql` (antes corre su `SELECT` de duplicados, debe dar 0 filas), `2026_12_intento_login.sql`, `2026_12_utf8mb4.sql` (el `ALTER DATABASE` va a mano), `2026_12_venta_sucursal.sql` y `2026_12_venta_anulacion.sql`.

## [1.3.1] - 2026-12-11

### Added

- **`php tests/run.php`**: corre cada test en su propio proceso, luego `scripts/check-escape.php` y PHPStan (si existe `tools/phpstan.phar`), y falla si cualquier paso falla. Es el comando de verificación del proyecto.
- **Tests nuevos**: autorización y reglas de anulación (`AutorizacionTest`), guards de usuarios (`UsuarioGuardsTest`), stock y cancelación de compras (`CompraStockTest`), sucursal del recibo (`VentaReciboSucursalTest`), dashboard general (`DashboardGeneralTest`), conteo por sucursal (`SucursalConteoTest`), rate limiting del login (`RateLimiterTest`), revocación de sesiones (`SesionTokenTest`) y un guard estático que exige CSRF en todo endpoint de escritura (`GuardEndpointsTest`).
- **`AuthorizationService::rolPuedeAnularVentas()`**: la regla "el vendedor no anula" vive en un solo lugar y la comparten el endpoint y los botones de las vistas.
- **`database/schema.sql` incluye los roles, el catálogo de permisos y su asignación inicial**; una instalación nueva puede iniciar sesión sin pasos extra.

### Changed

- **Recibo de venta**: muestra la sucursal del vendedor que registró la venta (la primera si no tiene ninguna asignada), en vez de siempre la primera.
- **Dashboard general**: los contadores y las listas recientes salen de consultas con `COUNT` y `LIMIT` en lugar de cargar tablas completas; fechas y montos nulos o inválidos se muestran como `-` y `0.00` en vez de `Invalid Date` o `NaN`.
- **Ventas y compras**: al confirmar se bloquean los botones de envío para evitar registrar dos veces el mismo formulario.
- **`database/seed.sql`** usa `idrol` en lugar de `cargo` y ya no escribe en `permisousuario`.
- **`config/conexion.php`**: un fallo de conexión se registra en el log y la página muestra un mensaje genérico, sin el detalle del error.
- **`.htaccess`** bloquea también `libs/` por HTTP (los ejemplos de TCPDF eran ejecutables).
- Se eliminó código sin uso (`getPorRangoFechas` de ventas y compras, `SucursalController::contarUsuarios`) y se corrigió el typo `vendror/` en `.gitignore`.
- **Imagen para redes** (`docs/social-preview.png` y su fuente SVG) para la vista previa del repositorio en GitHub y LinkedIn.
- **Menú lateral**: el enlace de la página actual queda activo y su grupo abierto (`public/js/core/sidebar-activo.js`); un enlace a carpeta mantiene activo su listado en las páginas de detalle y edición. El menú se mueve a `views/layouts/sidebar.php`.
- **Capturas del README actualizadas** (`docs/screenshots/`) y eliminadas seis imágenes de `public/img/` sin referencias (`AdminLTELogo.png`, `avatar.png`, `e-commerce_logo.png`, `icono_producto.svg`, `icono_venta.png`, `whatsapp.jpg`).
- **Logo nuevo**: un ticket de venta con la F recortada (`public/img/logo_flowpos.svg`), en la barra lateral y como favicon (`favicon.svg` con un corte simplificado para tamaños pequeños, y `favicon.ico`); reemplaza al icono genérico `logo_ventas.svg`, que se elimina. Incluye versión horizontal con la palabra "FlowPOS" en trazados (color y blanca para fondo oscuro), marca en blanco, iconos para móvil (`apple-touch-icon`, 192, 512 y maskable), `site.webmanifest` y `theme-color`; el login muestra el logo, la barra superior lo muestra en pantallas pequeñas y el README lo usa con variantes para modo claro y oscuro. El recibo muestra el logo del negocio arriba cuando `empresa.imagen` apunta a un PNG o JPG válido y la marca de FlowPOS pequeña al pie. Guía de uso en `docs/identidad-visual.md`.
- **Versión mínima de PHP documentada: 8.2** (README y `CLAUDE.md`); antes decían 7.4+. La aplicación se desarrolla y prueba en 8.2.12.
- **`APP_VERSION` subido a `1.3.1`** (`.env` y `.env.example`).

### Fixed

- **Usuarios: el formulario de edición podía desactivar al último administrador activo** y no cerraba sus sesiones; ahora aplica la misma regla que el botón de estado y cierra las sesiones de la cuenta desactivada.
- **Usuarios: cada edición dejaba `idsucursal` en NULL**; ahora conserva la sucursal actual.
- **Usuarios: si `crear()` fallaba, la imagen ya subida quedaba huérfana**; ahora se elimina.
- **Compras: cancelar una compra cuya mercadería ya se vendió** daba un error genérico; ahora responde "No se puede cancelar la compra: parte de la mercadería ya fue vendida" y no cambia el stock.
- **Compras: una compra cancelada no puede reactivarse** (la actualización de estado solo toca filas activas) y no se aceptan productos inactivos.
- **`Sucursal::contarUsuarios()`** devuelve entero.

## [1.3.0] - 2026-11-14

### Added

- **Tests de caracterización con BD de pruebas** (`tests/`): scripts PHP sin dependencias que corren contra `flowpos_test`, clonada la primera vez desde la estructura de `flowpos`; `tests/bootstrap.php` aborta si la conexión no apunta a esa base. Cubren el conteo de transacciones del dashboard (`DashboardConteoTest.php`), la validación de datos de venta (`VentaValidacionTest.php`) y el descuento atómico de stock (`VentaStockTest.php`). Ejecutar con `php tests/<Archivo>Test.php`.
- **PHPStan nivel 1 con baseline** (`phpstan.neon`, `phpstan-baseline.neon`): análisis estático solo de desarrollo; el binario va en `tools/phpstan.phar` (ignorado por git, se descarga aparte). El baseline congela los 356 hallazgos existentes (327 son variables de vistas) para que solo falle el código nuevo.
- **`requireAjaxEndpoint($permiso = null, $mensajeDenegado = …)`** en `views/layouts/session.php`: guard único de los endpoints AJAX de escritura (XHR, sesión, CSRF, cabecera JSON y permiso del módulo, con 403 JSON y `icon: error`). Sin permiso indicado, exige administrador.
- **`controllers/dashboard/DashboardBase.php`**: clase abstracta (Template Method) con el flujo común de los dashboards por rol; cada rol implementa solo `obtenerDatosRol()`.
- **Migración `database/migrations/2026_11_indices_fechas.sql`** (idempotente): índices `idx_venta_estado_fecha (estado, fechacreacion)`, `idx_compra_estado_fecha (estado, fechacompra)` e `idx_sesionusuario_horaingreso (horaingreso)`; también incluidos en `database/schema.sql`. Sobre una base existente, aplícala una vez.
- **`.htaccess` en `tests/` y `tools/`** (`Require all denied`) y la extensión `neon` en el bloqueo de la raíz.

### Changed

- **Filtros de fecha sargables**: los 22 `DATE(col) BETWEEN …` de dashboards, ventas, compras y sesiones pasan a `col >= :inicio AND col < DATE_ADD(:fin, INTERVAL 1 DAY)`; el índice por fecha ya se aprovecha (sobre 30 000 ventas sintéticas el plan pasó de `ALL` con ~30 360 filas a `range` con ~45). Los resultados son idénticos a los anteriores.
- **Los 14 endpoints AJAX de categorías, empresa, sucursales y roles** usan `requireAjaxEndpoint()` en vez de ~20 líneas de guard repetidas; mismos códigos HTTP que antes, con el 403 de roles ahora también con `icon: error`.
- **Dashboards de vendedor y supervisor** extienden `DashboardBase` (412→263 y 569→421 líneas). El dashboard general no cambia.
- **Listados de categorías, empresas, sucursales y roles** traen su conteo (productos, sucursales o usuarios activos) en una subconsulta dentro de `getAll()`/`getPorEmpresa()`, en lugar de una consulta por fila (7 consultas N+1 menos). Los `contar*()` individuales se conservan para las validaciones de desactivar.
- **El stock se descuenta de forma atómica** al vender: `UPDATE … WHERE stock >= :cantidad` y la venta se revierte entera si no alcanza, con el mensaje "Stock insuficiente para completar la venta" en vez del error del `CHECK` de la BD. `VentaController::validarReferencias()` suma las cantidades del mismo producto repetido en varias líneas y responde "Stock insuficiente para «producto»: disponible N, solicitado M".
- **`APP_VERSION` subido a `1.3.0`** (`.env` y `.env.example`).

### Fixed

- **Dashboard contaba dos veces las ventas con pago mixto**: `getEstadisticasGenerales` y `getDatosPeriodo` hacían `COUNT(*)` sobre el `JOIN` con `pagoventa`, de modo que una venta con dos pagos sumaba dos transacciones y distorsionaba la venta promedio (en los datos demo, 17 transacciones en vez de 15). Ahora `COUNT(DISTINCT v.idventa)`.
- **Sucursales: el conteo de usuarios ignoraba la sucursal**: `Sucursal::contarUsuarios()` contaba todos los usuarios activos del sistema, así que cada sucursal mostraba el mismo número y ninguna podía desactivarse mientras hubiera un usuario activo. Ahora filtra por `idsucursal`.

## [1.2.12] - 2026-10-18

### Security

- **`.htaccess` de la raíz volvía a servir `.env`, `.env.example`, `README.md` y demás `*.md`**: los `*` del regex de `FilesMatch` se habían convertido en `_`, el patrón dejaba de coincidir y esos archivos respondían 200 (con `DB_USER`/`DB_PASS` en `.env`). El patrón se reescribe sin asteriscos (`.+`, `(\..+)?`) para que ningún formateador Markdown lo vuelva a romper; verificado con `curl`: `.env`, `.env.example`, `README.md` y `database/schema.sql` responden 403.
- **Login sin delatar qué cuentas existen por tiempo de respuesta**: cuando el usuario no existe, `AuthController` ejecuta un `password_verify` contra un hash descartable (`igualarTiempoDeVerificacion()`); antes respondía más rápido que un usuario existente con clave incorrecta. Medido por HTTP: ~0,056 s en ambos casos.
- **`limite` de los dashboards acotado a 1–50** en `get_dashboard_data.php`, `get_supervisor_dashboard_data.php` y `get_vendedor_dashboard_data.php`; un valor negativo o enorme ya no llega a la consulta.

### Changed

- **`APP_VERSION` subido a `1.2.12`** (`.env` y `.env.example`).

## [1.2.11] - 2026-10-11

### Added

- **Purga automática de sesiones cerradas**: `SesionTokenService::purgarCerradas()` elimina las cerradas con más de 180 días (lotes de 500, nunca las activas) en ~1% de los logins, igual que la purga de `intento_login`. La pantalla de sesiones lo indica.
- **`scripts/check-escape.php`**: guard por CLI que falla si un modelo, controlador o servicio llama `htmlspecialchars()` o si una vista imprime un valor de arreglo u objeto sin `e()`. Las excepciones razonadas van en `scripts/check-escape.allow`.
- **`scripts/decodificar_entidades.php`**: migración de datos para el cambio de esquema de escape (dry-run por defecto, `--apply` para ejecutar; una sola pasada).
- Helpers **`e()`** (PHP, `session.php`) y **`escapeHtml()`** (JS, `common-utils.js`).

### Changed

- **Escape al mostrar en lugar de al guardar (requiere migrar datos)**: `sanitizarDatos()` de los nueve modelos (`Categoria`, `Cliente`, `Compra`, `Empresa`, `Producto`, `Rol`, `Sucursal`, `Usuario`, `Venta`) solo hace `trim`; los datos se guardan crudos y toda salida HTML usa `e()` en las vistas (texto y atributos), `escapeHtml()` en los templates JS (dashboards, ticket) y el recibo de TCPDF escapa al asignar cada variable (el texto del QR va crudo). Se eliminó `textoDesdeBD()`. **Al desplegar**: backup (`mysqldump`), publicar el código y ejecutar una sola vez `php scripts/decodificar_entidades.php --apply` (primero sin `--apply`); desplegar el código sin migrar muestra entidades literales en los datos viejos, y migrar sin el código muestra HTML escapado. Las sesiones abiertas conservan nombre y rol escapados hasta el siguiente login.
- **Sesiones: tablas con clave de orden numérica**: Inicio, Fin y Duración llevan `data-order` (timestamp/segundos); antes se ordenaban como texto (`d/m/Y`, "10 minutos" antes que "9").
- **Sesiones: historial global limitado a las últimas 1000 filas** (`SesionController::LIMITE_HISTORIAL`, aviso visible al alcanzarlo); la tabla se renderiza completa en el servidor y crecía con cada login. El detalle por usuario y las sesiones activas no se limitan.
- **Sesiones: acciones sin botones deshabilitados**: la fila sin acción muestra "—" y quien no es administrador ve un único aviso en vez de un candado por fila (el tooltip de un `<button disabled>` nunca se mostraba). Fotos de usuario con `loading="lazy"`.
- **Sesiones: indicadores neutros y sin redundancias**: las métricas de semana y duración promedio dejan de usar `warning`/`danger` (no son alertas); la columna Fin muestra "—" en sesiones activas (ya lo dice el badge Activa).
- **Sesiones: JS compartido** en `sesiones-common.js` (configuración de DataTables y confirmaciones de cierre), sin duplicar ~190 líneas entre el índice y el detalle.
- **Dashboards: filtros de fecha de tamaño normal**: "Desde", "Hasta" y "Aplicar" miden lo mismo que el selector de período (38 px); antes eran `input-group-sm`/`btn-sm` y `dashboard.css` forzaba `input[type="date"]` a la altura reducida (`1.8125rem`).
- **`.htaccess` de la raíz bloquea `scripts/`** (junto a `.git`, `.claude`, `database`, `docs` y `specs`).
- **`APP_VERSION` subido a `1.2.11`** (`.env` y `.env.example`).

### Fixed

- **Mensajes del dashboard con la clave de traducción en vez del texto**: `t('errorConexion')`, `t('cargando')` y `t('sinDatos')` no encontraban su clave (viven bajo `i18n.es.ticket`) y mostraban "errorConexion: Las fechas proporcionadas no son válidas"; ahora se piden como `ticket.errorConexion`, `ticket.cargando` y `ticket.sinDatos` en `dashboard.js`, `dashboard_supervisor.js`, `dashboard_vendedor.js` y `dashboard-core.js`.
- **Contraste de `.text-muted` en tablas rayadas** (`common.css`): la IP y notas secundarias de `sesiones` daban ~4,2:1 sobre `.table-striped`; ahora ~5,5:1 (WCAG AA).
- **Dashboard del supervisor mostraba "Las fechas proporcionadas no son válidas"** al cargar: el JS enviaba `fecha_inicio=null&fecha_fin=null` como texto y el servidor rechazaba el período predefinido. `Core.cargarDatosDashboard` ya no envía parámetros nulos o vacíos.
- **No se podía crear un usuario con `& < > " '` en la contraseña**: se escapaba antes de compararla con la confirmación y fallaba con "Las contraseñas no coinciden". La clave ya no pasa por ningún escape.
- **Correos con apóstrofo rechazados**: se validaban ya escapados (`o&#039;brien@…`) y el login los comparaba crudos contra la BD escapada.
- **Doble escape al editar**: los campos obligatorios vacíos se rellenaban con el valor ya escapado de la BD y se volvían a escapar al guardar; el `value` del formulario de edición mostraba entidades.
- **Entidades literales en pantalla**: flash de bienvenida, texto del QR del recibo, etiquetas de los gráficos, búsquedas del carrito y exportaciones.
- **XSS propio**: el ticket del dashboard escribía con `document.write` la empresa tecleada y los productos sin escapar.

## [1.2.10] - 2026-10-06

### Security

- **`ImagenService::eliminarImagen()` rechaza nombres con directorios** (`../`): el nombre sale de la BD y, antes de 1.2.9, `empresa.imagen` se guardaba desde el POST, así que una fila antigua podía apuntar fuera del directorio de subida.
- **Login sin enumeración de usuarios**: correo inexistente, documento inexistente y contraseña incorrecta responden lo mismo ("Credenciales incorrectas"); "cuenta desactivada" solo se revela si la contraseña es correcta.
- **Sin errores técnicos al usuario**: `mensajeErrorSeguro()` (`session.php`) reemplaza los 34 `'… : ' . getLastError()` de los controladores; el SQLSTATE/constraint va a `error_log` y solo se muestran los motivos de negocio. Los endpoints de dashboard dejan de devolver `$e->getMessage()`.
- **El sistema no puede quedarse sin administradores**: no se puede desactivar ni quitar el rol al último administrador activo (`Usuario::contarOtrosAdministradoresActivos()`).
- **`recibo.php` usa `requireLogin()`** (timeout, IP/User-Agent y revocación), no solo la bandera de sesión.
- **Vistas `views/dashboard/*.php` exigen sesión** si se piden directamente.
- **Flash de `common-utils.js` y `login.js` con `titleText`** (el mensaje ya no se interpreta como HTML).

### Fixed

- **Ventas por POST directo**: se rechazan clientes inexistentes y productos inactivos, y el cambio del efectivo lo calcula el servidor (`pagorecibido − monto`).
- **Estadísticas de ventas y compras filtradas por usuario** para quien no es administrador (antes mostraban el total global junto a un listado filtrado).
- **Estado en la edición de categorías y sucursales**: el modal lo ofrecía pero no se guardaba; ahora se aplica con la misma regla que el botón de desactivar (productos/usuarios asociados).
- **Doble escape visible**: nombres y documentos en `create-venta.js` se decodifican con `textoDesdeBD()` antes de `textContent`; `dashboard_general.js` deja de escapar un dato ya escapado.
- Quitado el `error_log` de depuración de `DashboardSupervisorController`.

### Removed

- Código muerto sin llamadores: `VentaController` (`guardara`, `generarTicket`, `obtenerPorRangoFechas`, `reportePorFechas`, `tienePagosMixtos`), `CompraController::obtenerPorRangoFechas`, `Venta::tienePagosMixtos`, `Producto` (`reducirStock`, `incrementarStock`, `verificarStock`, `getByNombre`), `ImagenService::redimensionarImagen`, `AuthController::showLoginForm`, `Usuario::obtenerEstadoPorCorreo`, `UsuarioController::actualizarPerfil`, `ClienteController::buscar` y `showToast()`.

### Changed

- **`APP_VERSION` subido a `1.2.10`** (`.env` y `.env.example`).

## [1.2.9] - 2026-10-06

### Security

- **XSS por regresión del doble escape (1.2.8)**: al quitar `htmlspecialchars()` de los atributos `data-*`, el navegador decodificaba la entidad en `dataset` y el valor crudo llegaba al `title` de SweetAlert2 (que es HTML). Un vendedor podía ponerse `<img onerror>` como nombre y ejecutarlo con la sesión de un administrador al cerrar su sesión. Todos los `title` de `Swal.fire` con datos de usuario/producto/cliente/rol pasan a `titleText` (confirmarCambioEstado, sesiones, ventas, categorías, sucursales, roles, empresas).
- **Impresión de DataTables**: el botón print inyecta las celdas con `innerHTML`; `exportarTextoPlano()` devuelve texto decodificado, así que una celda `&lt;img onerror&gt;` se ejecutaba al imprimir. `common-utils.js` envuelve la acción del botón print para escapar el resultado de `format.body` solo ahí.
- **`.htaccess` en la raíz**: `.env`, `.git/`, `database/` (esquema y seeds), `docs/`, `.claude/` y los `*.md`/`*.sql`/`*.log` se servían por HTTP (el `.env` expone las credenciales de BD y `.git` permite bajar el repositorio). Ahora responden 403 y se desactiva el listado de directorios.
- **Permisos en los 9 endpoints AJAX de categorías, empresa y sucursales** (`controllers/{categoria,empresa,sucursal}/*_ajax.php`): solo exigían sesión y CSRF, así que un vendedor podía crear, editar o desactivar con un POST directo. Ahora exigen el permiso del módulo o ser administrador (403 JSON).
- **Desactivar un usuario cierra sus sesiones** (`motivo_cierre = admin_user`); antes seguía operando por el timeout deslizante.

### Fixed (ventas y compras)

- **Descuento con una sola semántica (por unidad)**: el formulario, el recibo y los dashboards lo trataban por unidad, pero `VentaController` (total), `calcularTotales()`, `show.php` y el ticket lo restaban por línea. Toda venta con cantidad ≥2 y descuento fallaba con "El total de los pagos no coincide". Ahora todo usa `cantidad × (precio − descuento)`, y `Venta::validarDatos()` rechaza descuentos negativos o mayores al precio unitario (POST directo).
- **Una compra cancelada ya no se puede reactivar** con `accion=completar` (restaba el stock al cancelar y no lo devolvía al reactivar; el ciclo cancelar → completar → cancelar lo restaba dos veces).
- **`Venta::anular()` y `Compra::cancelar()` bloquean la fila (`SELECT … FOR UPDATE`)**: dos peticiones concurrentes revertían el stock dos veces.

- **Pago mixto**: los conteos de `.metodo-pago-item` en `create-venta.js` incluían la plantilla oculta; ahora se acotan a `#contenedor-pagos` (al pulsar "Mixto" no se agregaba el primer método y se podía borrar el último).
- **Productos**: `codigo` y `stockmaximo` son opcionales en el formulario pero `NOT NULL` en la tabla (y hay `CHECK stockmaximo >= stockminimo`): crear/editar fallaba con el error SQL crudo. Ahora el código se autogenera (`PRD-NNNNNN`, o se conserva el existente al editar) y el máximo vacío toma el mayor entre mínimo y stock.
- **Editar un producto ya no pisa el stock**: el formulario envía `stock_original` y el servidor aplica la diferencia (`stock = stock + delta`), así las ventas o compras hechas con el formulario abierto no se pierden.
- **Logo de empresa**: nunca se guardaba (el controlador leía `$_POST['imagen']`, que no existe, y al editar se borraba). Ahora se sube con `ImagenService` a `public/uploads/empresas/`, se conserva al editar sin archivo y el anterior se borra tras el UPDATE; ya no se acepta un nombre de archivo desde el POST. Documentado el `chmod` del nuevo directorio.
- **Cambiar el rol de un usuario cierra sus sesiones** (`security`): `$_SESSION['usuario_rol']` se fija al iniciar sesión, así que un supervisor degradado seguía anulando ventas hasta que expirara. La sesión propia se respeta.
- **Editar usuario valida la clave antes del UPDATE** (antes los datos quedaban guardados y se mostraba un error de confirmación).
- **Compras**: `preciocompra` negativo y `fechacompra` ilegible se rechazan (la fecha del formulario se normaliza a `Y-m-d H:i:s`).
- **Cookie de sesión** con `HttpOnly`, `SameSite=Lax` y `Secure` bajo HTTPS (verificado: `httpOnly: true`, `sameSite: Lax`).

### Removed

- `AuthController::verificarSesion()`: código muerto que no validaba el token de revocación.

### Fixed

- Etiqueta "Cambio de contraseña" para `password_change` en el panel de sesiones.

## [1.2.8] - 2026-09-28

### Added

- **`exportarTextoPlano()` en `public/js/core/common-utils.js`**: normaliza una celda de DataTables (borra etiquetas, colapsa espacios, decodifica entidades) antes de exportarla. Es obligatorio como primer paso de toda función `exportOptions.format.body` — declarar ese callback **desactiva** el `stripHtml` por defecto de DataTables, así que sin este filtro cualquier badge/imagen/link de la celda sale como HTML crudo en Excel/PDF. Los 14 `format.body` del proyecto ahora lo usan.
- **`motivoCorteSesion()` en `views/layouts/session.php`**: helper único que cierra la fila de auditoría con el motivo correcto (`timeout`/`security`/`logout`/`password_change`) y devuelve el string de flash. Lo usan `requireLogin()` y el cambio de clave del perfil; un corte de sesión sin él dejaba `motivo_cierre` en `NULL`.
- **`public/uploads/.htaccess`**: bloquea la ejecución de scripts en los directorios de subida (`<FilesMatch>` sobre extensiones ejecutables + `php_flag engine off`).

### Changed

- **Eliminado el doble escape de XSS en 18 vistas (63 llamadas de `htmlspecialchars()` redundantes)**: el patrón "escape-at-storage" de `sanitizarDatos()` ya escapa al guardar, así que las vistas devolvían texto como `A &amp;amp; B` en lugar de `A &amp; B`. Credenciales de escritura, nombres, descripciones, direcciones y observaciones en categorías, usuarios, sesiones, sucursales, permisos, dashboards, productos, ventas, compras y empresa.
- **`AuthorizationService` sin código muerto**: borrados los 5 métodos `@deprecated` (`obtener*PorUsuario`) que seguían leyendo la tabla `permisousuario`, eliminada en la migración a RBAC. Sin call sites rotos.
- **Código muerto eliminado**: `regenerateCSRFToken()` (`views/layouts/session.php`) y `Conexion::query()` (`config/conexion.php`), ambos sin llamadores.
- **Exportaciones de DataTables corregidas en 11 módulos**: `clientes` dejó de exportar la columna "Acciones"; `productos` dejó de exportar "Imagen" y ahora sí exporta "Estado" (`[0,1,2,3,5,6,7]`). Verificado empíricamente: 24/24 exportaciones (CSV + Excel × 12 módulos) sin HTML crudo ni entidades.
- **Permisos de subida corregidos en docs**: `chmod 777 public/uploads/ public/uploads/productos/ public/uploads/usuarios/` (Apache corre como `daemon`); se quitó la referencia a `public/uploads/clientes/`, directorio inexistente.
- **38 archivos migrados de CRLF a LF** (normalización de fin de línea, sin cambios de contenido).
- **`APP_VERSION` subido a `1.2.8`** (`.env` y `.env.example`).

### Fixed

- **`Producto::getUltimosMovimientos()` devolvía siempre `[]`**: la consulta hacía `JOIN` sobre la tabla inexistente `persona` (la real es `cliente`), usaba `v.fechaventa` (la real es `fechacreacion`) y referenciaba `bano`/`servicio_bano`, tampoco existentes — la tabla "Últimos Movimientos" del detalle de producto salía vacía sin error en logs. Corregido a `cliente` + `fechacreacion`, con la rama de baños aislada en su propio `try/catch`.
- **HTML crudo en exportaciones Excel**: `categorias` (badge "N productos"), `clientes` (badge de Estado) y `productos` (`<img>` de imagen + `<i>` de stock) volcaban el marcado literal al archivo porque su `format.body` no cubría esas columnas.
- **Imagen de perfil/producto borrada antes de confirmar el guardado**: en los 4 flujos con subida de imagen (`PerfilController`, `UsuarioController::actualizar()`, `UsuarioController::actualizarPerfil()`, `ProductoController::actualizar()`) la imagen vieja ahora se elimina solo después de un `UPDATE` exitoso, y la nueva se descarta si el guardado falla — antes un fallo de base de datos dejaba al usuario con el archivo viejo ya borrado. `producto_default.png` (asset compartido) no se borra.
- **Cambio de clave cierra la sesión de auditoría**: `PerfilController::cambiarClave()` y el reset desde `UsuarioController::actualizar()` llaman a `SesionTokenService::cerrarPorUsuario()` con el motivo `password_change` (nueva constante, comentario de `schema.sql` actualizado).
- **`ajax_cambiar_clave_perfil.php` ahora responde 401 + JSON** al fallar el corte de sesión, en vez de seguir la rama de redirect de `isAuthenticated()` que rompía la llamada AJAX.
- **`views/ventas/recibo.php` incluye TCPDF vía `__DIR__`**, no con ruta relativa al CWD del script.

### Note

- Verificación de exportaciones por Blob (wrapper sobre `URL.createObjectURL` + lectura de `xl/worksheets/sheet1.xml` y del CSV) en sesión de navegador con caché fría.
- Dos hallazgos descartados por análisis: `Usuario.cargo` se resuelve como alias SQL sobre `rol.nombre` en `Usuario::getById()` (no depende de la columna `cargo`, ya eliminada) y el `min-height` de `.select2-container` en `dashboard.css` no entra en conflicto con `common.css`.

## [1.2.7] - 2026-09-25

### Added

- **Revocación real de sesiones**: cada login genera un token aleatorio (guardado en `$_SESSION`) y su SHA-256 en la nueva columna `sesionusuario.token_hash` (migración `database/migrations/2026_09_sesiones_revocacion.sql`, idempotente). `isAuthenticated()` revalida la sesión en cada request (fail closed): si un administrador cerró la fila en BD, la sesión del navegador muere en el siguiente request. Motivos de cierre: `logout`, `timeout`, `security`, `admin_row`, `admin_user`, `migration`.
- **Detalle de sesiones por usuario** (`views/sesiones/usuario.php`): nueva vista con info-boxes de estadísticas y tabla de sesiones del usuario; el nombre de usuario en el índice enlaza a ella.
- **Gate admin para cierre de sesiones**: `cerrar_sesion.php` y `cerrar_sesiones_usuario.php` exigen `AuthorizationService::esAdministrador()`; el rol supervisor solo consulta (candado en la UI, POST directo rechazado con mensaje flash).

### Changed

- **Índice de sesiones migrado al layout full-width estándar**: eliminado el sidebar derecho de "Top usuarios" y el modal "Ver sesiones" (esa información ahora vive en la vista de detalle); tabla estándar con DataTables responsive, exportaciones sin columna Acciones y handlers delegados.
- **`requireLogin()` distingue sesión revocada de sesión caducada**: muestra "Su sesión fue finalizada. Inicie sesión nuevamente." cuando la sesión fue cerrada por un administrador o por seguridad.
- **Guards de sesión unificados**: `isset($_SESSION['usuario_id'])` → `isAuthenticated()` en `index.php`, `ventas/recibo.php` y los endpoints de perfil.

### Fixed

- **Contraste WCAG AA en `common.css`**: `.btn-success`/`.text-success` oscurecidos a `#1e7e34` (3.1:1 → 4.9:1), enlaces `.user-block .username a` a `#0056b3` (3.97:1 → ~7:1) y `flex-wrap` en la paginación de DataTables (elimina 20px de scroll horizontal a 375px con muchas páginas).
- **`heading-order` en vistas de sesiones**: `card-title` pasó de `h3` a `h2.h3` (visual idéntico, sin salto tras el `h1` del content-header).
- **`token_hash` fuera de HTML/JS/exportaciones**: `Sesion::COLUMNAS_SESION` excluye el hash en los tres SELECT del modelo.
- **`APP_VERSION` subido a `1.2.7`**.

### Note

- Auditoría axe-core del módulo sesiones (índice y detalle, admin y supervisor, viewports 1440/768/375): 0 violaciones; sin overflow horizontal.

## [1.2.6] - 2026-09-20

### Added

- **Ventas sin cliente (Consumidor Final)**: removida la validación requerida del campo `idcliente` en el frontend; el backend ya soportaba `NULL` pero el controller ahora usa `!empty()` para evitar que un string vacío se convierta en `0` (que violaría la FK constraint). Las ventas sin cliente se muestran como "Consumidor Final" en index, show y recibo.

### Changed

- **Theming global de SweetAlert2**: tokens `--swal-confirm`, `--swal-cancel`, `--swal-danger` centralizados en `common.css :root`; todos los módulos (ventas, compras, empresas, sucursales, categorías, roles, sesiones, productos) ahora usan `getComputedStyle()` en vez de hex hardcodeados.
- **Lazy render en modal de productos**: `renderizarListaProductos()` reescrito como `renderizarSiguientePagina()` con paginación de 20 productos por carga + botón "Cargar más"; evita renderizar cientos de nodos DOM al abrir el modal.
- **Debounce en búsqueda de productos**: input del modal de productos usa `debounce(200ms)` para evitar re-renders en cada tecla.
- **`APP_VERSION` subido a `1.2.6`**.

### Fixed

- **Cliente Top info-box con ventas Consumidor Final**: corregido edge case en `views/ventas/index.php` donde ventas sin cliente (`idcliente = NULL`) causaban que el `LEFT JOIN` devolviera una fila con `nombre_cliente = NULL`, renderizando string vacío en vez de "N/A". Fix: `!empty()` en vez de solo verificar truthiness del array.
- **A11y en módulo ventas**: `aria-label="Contraer panel"` en 5 botones collapse (`index.php`, `create.php`, `show.php`); `aria-label` en 2 inputs de búsqueda del modal de productos/clientes; `aria-live="polite"` en `#carrito-vacio`; `role="listbox"` + `role="option"` en el listado de productos del modal.
- **Performance en cálculos de totales**: `debounce(150ms)` en handlers de input de cantidad, precio y descuento del carrito (`create-venta.js`).
- **Trailing space en show-venta.js**: eliminado espacio extra en `cancelButtonColor: '#6c757d '`.

### Note

- Auditoría impeccable del módulo ventas: score final 18/20 (A11y 3, Perf 4, Theming 3, Responsive 4, Integrity 4).

## [1.2.5] - 2026-09-15

### Fixed

- **Refactor masivo del módulo Dashboard (P0 implementation integrity)**: eliminado ~1,200 líneas duplicadas entre `dashboard.js`, `dashboard_supervisor.js`, `dashboard_vendedor.js` extrayendo lógica compartida a nuevo `dashboard-core.js` (cache 5 min, fetch con manejo de errores, loading states, Chart.js 4+ config, selector de período, fechas por defecto, impresión de tickets, formateo moneda/porcentaje/fechas, tablas accesibles para gráficos).
- **Accesibilidad (P0 a11y)**: gráficos canvas ahora incluyen tablas `<table class="sr-only">` con `aria-describedby` para screen readers; indicadores de tendencia en KPIs usan texto (`+`/`-`, `▲`/`▼`) además de color (WCAG 1.4.1); Select2 inicializado con `dropdownParent` para teclado en móviles.
- **Chart.js API moderna (P0 harden)**: migrado `Chart.defaults.global` (deprecated) a `Chart.defaults.font/color/responsive/plugins/animation` (Chart.js 4+).
- **Autorización consistente (P0 harden)**: endpoints `get_supervisor_dashboard_data.php` y `get_vendedor_dashboard_data.php` usan `AuthorizationService::tienePermisoNombre($id, 'dashboard_supervisor'|'dashboard_vendedor')` en vez de `strtolower(rol)` — permisos nuevos agregados a BD y asignados a roles supervisor/vendedor/admin.
- **Theming vía CSS custom properties (P1 theming)**: paleta de gráficos en `--chart-color-*` con overrides `[data-theme="dark"]`; dark mode funcional para canvas, info-boxes, cards, tablas, badges, progress bars, Select2.
- **Paridad de features en vendedor**: selector de período ahora incluye "Este año" y "Personalizado" con date range picker.
- **Performance**: `<script defer>` en Chart.js; lazy-load de gráficos preparado (IntersectionObserver pending).
- **`APP_VERSION` subido a `1.2.5`**: `dashboard.css`, `dashboard-core.js`, assets de módulo se sirven con `?v=<APP_VERSION>`.

### Note

- `CLAUDE.md` actualizado: patrones de refactor (dashboard-core), a11y de gráficos (tablas sr-only + aria-describedby), autorización por permiso granular vs rol string, theming de Chart.js via CSS custom properties.

## [1.2.4] - 2026-09-15

### Fixed

- **Auditoría impeccable del módulo usuarios (16/20 → 20/20)** sobre `views/usuarios/{index,create,update,show,perfil}.php`, el nuevo `public/css/modules/usuarios/usuarios.css`, `public/js/modules/usuarios/{index-usuarios,show-usuario}.js`, `public/js/core/common-utils.js` y `public/css/core/common.css`. Tras los cambios, axe-core (WCAG 2.1 A/AA) reporta 0 violaciones en las 5 vistas del módulo:
  - **Contraste WCAG AA en `common.css`** (global, sin dark mode → sin contraparte): pestañas inactivas de `card-outline-tabs` oscurecidas de `#17a2b8` (3.04:1) a `#117a8b` (5.02:1, hover `#0e6c7a`) — mismo token que `badge-info`/`btn-info`, mejora el color info original que se agregó en 1.1.2; enlaces e íconos del navbar (`.main-header .navbar-nav .nav-link`) de `rgba(0,0,0,.5)` (computed `#7c7d7d`, 3.91:1) a `#495057` (7.76:1) con `!important` (AdminLTE define ese color con `!important` propio); pills usados como tablist (`.nav-pills[role="tablist"] .nav-link.active`, ej. perfil) con activa de `#007bff` (3.97:1) → `#0056b3` (7.04:1) — el `nav-sidebar` del layout no lleva `role="tablist"` y conserva sus propios estados.
  - **Nuevo `public/css/modules/usuarios/usuarios.css`** (+ `$module_styles` en `show.php`): `.info-box.bg-light .info-box-content .text-muted` oscurecido a `#495057` (4.44:1 → 7.76:1 sobre `#f8f9fa`) — `.text-muted` de Bootstrap se define con `!important`, por eso el override vive en CSS de módulo y no en `common.css`.
  - **Nombres accesibles y roles ARIA**: `aria-label="Contraer panel"` en el botón de colapso de `index.php` (`button-name`/`link-name` axe critical/serious); `role="presentation"` en los `<li>` que envuelven los `<a role="tab">` de `show.php` (personal/contacto/permisos/sistema) y `perfil.php` (imagen/contraseña) — sin él axe flaggea `aria-required-children`/`listitem` porque el hijo directo del `role="tablist"` es un `<li>` y no el `tab`; `role="status"` en el badge de estado del avatar (`#avatarEstadoBadge`) de `show.php`, que cambia dinámicamente.
  - **Sincronización global de `aria-selected` para pills**: el handler `shown.bs.tab` de `common-utils.js` ahora aplica a `[data-toggle="tab"],[data-toggle="pill"]` — las pestañas tipo pill (perfil) actualizan `aria-selected` en cada cambio como ya hacían los tabs de las vistas "show" (antes quedaban con los valores estáticos del HTML).
  - **Botones de reporte de `index-usuarios.js`**: `exportOptions.columns` corregido a `[0,1,2,3,4,6,7]` en copy/pdf/excel/csv/print (excluye la columna Imágen 5 y Acciones 8; antes incluía Imágen y omitía Cargo/Estado); eliminado el `format.body` de la columna Imágen (código muerto que apuntaba a una columna que ya no se exportaba).
  - **Migración a `confirmarCambioEstado()`**: `index-usuarios.js` y `show-usuario.js` reemplazan el bloque SweetAlert2 + `submitCsrfForm` duplicado (que ya se había eliminado en productos/clientes) por el helper compartido de `common-utils.js`.
  - **Previews y alts**: los `<img id="preview-image">` de `create.php`, `update.php` y `perfil.php` ya no usan `src="#"` — el `src` lo asigna el JS al seleccionar el archivo y solo entonces se muestra la card (verificado en navegador); el detector de imágenes rotas marca estos `<img>` sin `src` como broken-image, falso positivo conocido porque nunca se renderizan sin `src`. Miniaturas de `index.php` con `alt` descriptivo (`"Foto de <Nombre> <Apellido>"` / `"Foto por defecto"`) en lugar del genérico `"Imagen"`, y `perfil.php` con `alt="Foto de perfil"` en español (era "User profile picture").
- **`APP_VERSION` subido a `1.2.4`**: `common.css`, `usuarios.css`, `common-utils.js` y los assets de módulo se sirven con `?v=<APP_VERSION>`. `.env.example` realineado a `1.2.4` (había quedado en `1.2.2` desde el release anterior).

### Note

- `CLAUDE.md` actualizado: lista de utilidades de `common.css` ampliada con los nuevos overrides de contraste (tabs inactivos, navbar, pills activos) y lecciones nuevas (preview sin `src="#"`, `role="presentation"` en tablists con `<li>` wrapper, sincronización global de `aria-selected` en pills, `exportOptions` excluyendo también columnas de imagen). `PROMPTS.md` y `README.md` alineados.

## [1.2.3] - 2026-09-11

### Fixed

- **Auditoría impeccable del módulo compras — fixes de accesibilidad (WCAG AA)** sobre `views/compras/{index,create}.php`, `public/js/modules/compras/create-compra.js` y `public/css/modules/compras/compras.css`. Los hallazgos se detectaron con axe-core (WCAG 2.1 A/AA) en los estados condicionales (modal abierto, carrito con productos), no solo en el DOM inicial:
  - `aria-label` en los botones icon-only de la tabla de compras ("Ver detalles" y "Cancelar compra") — `link-name`/`button-name` que fallaban con axe critical/serious; ventas ya lo tenía.
  - Inputs del carrito (`cantidad`, `precio`) con `aria-label` (el `data-label` CSS solo era visual) y `invalid-feedback` por campo; `create-compra.js` vincula cada input con su feedback vía `aria-describedby` con IDs únicos por producto (patrón replicado de `ventas/create-venta.js`) y conmuta `aria-invalid` en la validación.
  - Botón "Eliminar producto" de cada fila con `aria-label` (el texto "Eliminar" estaba oculto en desktop vía `d-md-none`).
  - `fechacompra` con `invalid-feedback` + `aria-describedby` + `aria-invalid` al validar.
  - Header del modal "Agregar Producto": `.bg-primary` (#007bff, 3.98:1 con texto blanco) oscurecido a `#0056b3` (~7:1) solo para `#modal-productos` en `compras.css`, sin tocar el utilitario global.
- **Auditoría impeccable del módulo compras — fixes P2 (accesibilidad)** sobre `views/compras/{index,create,show}.php` y `public/css/modules/compras/compras.css`:
  - `aria-label="Contraer panel"` en los botones `.btn-tool[data-card-widget="collapse"]` de index y show (×2): button-name axe critical resuelto, patrón consistente con roles/permisos.
  - `tabindex="0"` en el `.table-responsive` de show.php: scrollable-region-focusable axe serious resuelto (la tabla de detalle de productos ahora es navegable por teclado).
  - `aria-label="Buscar producto por nombre o código"` en `#modal-buscar-producto`: input del modal con solo placeholder → nombre accesible explícito.
  - `.box-profile .text-muted` oscurecido a `#495057` (8.18:1) en `compras.css`: el label "Total Compra" (4.69:1, Bootstrap 4 lo define con `!important`) estaba en el umbral de WCAG AA. Se agrega `$module_styles = ['compras/compras']` a `show.php`: era la única vista del módulo que no cargaba `compras.css` (index/create sí lo hacían).
- **Auditoría impeccable del módulo compras — fixes P3 (layout compartido)** sobre `views/layouts/header.php` y `public/css/core/common.css` (beneficia todos los módulos):
  - `role="menu"` eliminado del `<ul class="nav nav-pills nav-sidebar">` del sidebar: AdminLTE lo seteaba por defecto y hacía que axe flagge `aria-required-children` (children are not role=menuitem) y el enmascaramiento de los `<li>` como items de lista (violation `listitem`). El treeview JS (`data-widget="treeview"`) no depende de este atributo — verificado que el submenú sigue expandiendo correctamente.
  - `aria-label` en los tres iconos icon-only del navbar: pushmenu ("Alternar menú lateral"), fullscreen ("Pantalla completa"), user dropdown ("Menú de usuario"): `link-name` resuelto.
  - `aria-label` en ambos landmarks `<nav>`: "Barra de navegación principal" (`.main-header`) y "Menú lateral" (sidebar): `landmark-unique` resuelto.
  - `.breadcrumb-item a` oscurecido a `#0056b3` (7.04:1, mismo token que `badge-primary`), `.breadcrumb-item.active` y el separador `::before` a `#495057` (8.18:1): `color-contrast` del breadcrumb del content-header resuelto.
  - `.footer-content` con `color: #495057` (8.18:1) y enlace `.text-decoration-none` con `#0056b3` (7.04:1): `color-contrast` del `main-footer` resuelto (AdminLTE dejaba #869099 a 3.25:1).
  - Touch targets (WCAG 2.5.5) de `.btn-sm` aislados: en `@media (pointer: coarse)` se expande el área de toque a 44px con un `::before` centrado (`width/height: max(100%, 44px)`) sin alterar el tamaño visual de la caja — cubre botones como "Nueva Compra", "Agregar Producto" y "Eliminar producto" que quedaban en ~31px. La regla de `.btn-group>.btn-sm` (min-height real) y `.dt-buttons>.btn` ya existían; la nueva no les aplica doble crecimiento (max(100%, 44px) = 100% cuando el box ya mide 44px).
- **`APP_VERSION` queda en `1.2.3`**: `compras.css`, `create-compra.js` y `common.css` se sirven con `?v=<APP_VERSION>`. Sin el bump del query string el navegador sigue sirviendo la copia cacheada y los fixes no llegan al usuario.

## [1.2.2] - 2026-09-08

### Fixed

- **Auditoría impeccable del módulo roles (13/20 → 18/20)** sobre `views/roles/index.php` y `views/roles/permisos.php`. Tras los cambios, axe-core reporta 0 violaciones WCAG 2 A/AA en el contenido del módulo:
  - Doble escape eliminado en `nombre` / `descripcion` / `data-*` / `aria-label`: `Rol::sanitizarDatos()` ya escapa al guardar (patrón "escape-at-storage"). Se conserva `htmlspecialchars()` sobre los nombres del catálogo `permiso` y las categorías, que no pasan por ese modelo.
  - Matriz de permisos: primera columna, cabecera de roles y etiqueta de categoría con `position: sticky` para no perder el contexto de fila al hacer scroll horizontal en móvil; descripción de cada permiso vía `AuthorizationService::descripcionPermiso()`; celda de checkbox clicable en todo su relleno para alcanzar el área táctil de 44px (WCAG 2.5.5); aviso de "cambios sin guardar" por columna con `beforeunload`; `caption`, `scope` y `aria-label` en la tabla.
  - `views/roles/index.php`: el botón "Desactivar" se oculta cuando el rol sería el último administrador activo (misma barrera que ya aplicaba el endpoint en servidor).
  - `aria-label` en el botón de colapso del panel (`.btn-tool[data-card-widget="collapse"]`) de ambas vistas.
- **Contraste de controles sólidos** (`public/css/core/common.css`, global a todo el proyecto):
  - `.btn-primary` (`#007bff` → `#0056b3`, ~7:1) y `.btn-info` (`#17a2b8` → `#117a8b`, ~5:1) oscurecidos: los fondos sólidos de AdminLTE con texto blanco fallaban WCAG AA 1.4.3. Estados `:disabled` exentos.
  - `.btn:focus-visible` restituye un contorno sólido visible por teclado (WCAG 2.4.11); AdminLTE lo reducía a una sombra tenue.
  - `.badge-success` / `.badge-info` / `.badge-primary` oscurecidos sobre los defaults de Bootstrap/AdminLTE, que con texto blanco al tamaño de badge fallaban WCAG AA. Sin dark mode → sin contraparte.
- **`APP_VERSION` subido a `1.2.2`**: `common.css` y los assets de módulo se sirven con `?v=<APP_VERSION>`. Sin el bump, el navegador sigue sirviendo la copia cacheada de `common.css` y los fixes de contraste anteriores no llegan al usuario.

### Note

- `CLAUDE.md` actualizado: sección de autorización, flujo de request y tablas de BD alineados con RBAC (se eliminaron referencias residuales a `cargo`, `permisousuario` y `requireRole()`); nuevas utilidades de `common.css` documentadas; lección nueva sobre el bump obligatorio de `APP_VERSION` al tocar assets versionados. Misma regla añadida a `PROMPTS.md` y `CONTRIBUTING.md`.

## [1.2.1] - 2026-08-30

### Added

- **Restricción de anulación de ventas al rol supervisor/administrador**: el rol `vendedor` ya no puede anular ventas. Resuelto con un rol-check puntual (`strtolower($_SESSION['usuario_rol']) === 'vendedor'`) en `controllers/ventas/anular_venta.php` como barrera real — un POST directo evadiendo el HTML es rechazado con mensaje flash y redirect al listado. El botón "Anular" se oculta además en `views/ventas/index.php` y `views/ventas/show.php` para ese rol (solo limpieza de UI). Decisión deliberada de no introducir un permiso de acción granular (`ventas.anular`) por un solo caso; el catálogo `permiso` sigue siendo de granularidad por módulo. Verificado en Playwright con las 3 cuentas demo: vendedor bloqueado (botón oculto + POST rechazado), supervisor y administrador anulan sin cambios.

### Fixed

- **Auditoría impeccable del módulo permisos (14/20 → 18/20)** sobre `views/permisos/index.php` y `public/js/modules/permisos/index-permisos.js`:
  - Aviso `alert alert-info` (fondo sólido de AdminLTE, 3.04:1, falla WCAG AA) migrado a `alert alert-default-info` (~7:1). AdminLTE sobrescribe todas las variantes `.alert-*` de Bootstrap con fondo oscuro; hay que usar las variantes `alert-default-*`.
  - El aviso de "solo lectura" ahora es visible también para no-administradores (antes envuelto en `if esAdministrador`), con copy adaptado por rol: el no-admin ve el texto sin el enlace a la matriz de permisos.
  - Columna "Estado" eliminada de la tabla (siempre "Activo", sin UI para cambiarla; `badge-success` fallaba contraste). Tabla de 4 → 3 columnas; `exportOptions.columns` ajustado a `[0,1,2]` en copy/pdf/excel/csv/print, quitado el formateo de la columna Estado en el PDF, y `format.body` de Excel/print aplana los badges de roles a una lista separada por comas.
  - `aria-label` agregado al botón de colapso del panel y al `<table>`.
  - Línea muerta `$('[data-toggle="tooltip"]').tooltip();` eliminada del JS (la vista no tiene tooltips).
- **Barrido de accesibilidad de contraste fuera del módulo permisos**:
  - `public/css/core/common.css`: nueva regla `.dataTables_wrapper .pagination .page-item:not(.active):not(.disabled) .page-link { color: #0056b3 }` — oscurece el `#007bff` (3.98:1) heredado de AdminLTE en la paginación de todos los DataTables del proyecto a ~5.9:1. El `:not()` deja intactas la página activa y los botones deshabilitados.
  - `alert alert-info` → `alert-default-info` en `views/usuarios/perfil.php`, `views/usuarios/show.php`, `views/usuarios/update.php` y `views/productos/show.php` (mismo override sólido de AdminLTE).
  - Cierre del barrido: migradas también las `alert-danger` / `alert-warning` / `alert-success` restantes a variantes `alert-default-*` en `views/productos/show.php` (bloques de estado de stock y de margen), `views/ventas/show.php` y `views/compras/show.php` (aviso de la sección de observaciones). Ya no quedan `.alert-*` sólidas de AdminLTE en `views/` fuera del patrón `alert-default-*`; estas variantes conservan el mismo aspecto en dark-mode, sin contraparte `body.dark-mode`.
  - `common.css`: área táctil de 44px (WCAG 2.5.5) extendida a los botones de reporte de DataTables (`.dt-buttons > .btn`), que no forman un `.btn-group` y por eso no los cubría la regla `@media (pointer: coarse)` existente.

## [1.2.0] - 2026-08-26

### Fixed

- **Re-auditoría de código sobre productos+clientes (2026-08-26)**: segunda pasada de `/code-review` tras cerrar la ronda del 2026-08-18, para confirmar que el diff commiteado no introdujo regresiones. Encontró y corrigió 7 hallazgos:
  - `views/productos/create.php`/`update.php` — `<div class="container-fluid">` sin su `</div>` de cierre tras el refactor a cards, rompiendo el layout/footer de AdminLTE en toda la página.
  - `views/clientes/show.php` — el stat box "Última Compra" seguía leyendo `$compras[0]` (sin filtrar por estado) en vez de `$comprasValidas[0]`, mostrando una venta anulada como la más reciente.
  - `views/productos/update.php` — doble escape en la Vista Previa: `htmlspecialchars()` aplicado sobre campos que `Producto::sanitizarDatos()` ya escapa al guardar (ver patrón "escape-at-storage" documentado en `CLAUDE.md`).
  - `views/productos/update.php` — el refactor a cards eliminó la card "Acciones Rápidas" (cambiar estado desde edición) sin reemplazo; agregada una card "Acciones Adicionales" equivalente a la de `clientes/update.php`.
  - `public/js/modules/productos/vista-previa-producto.js` — formateaba el precio inline en vez de usar el helper compartido `formatCurrency()` de `common-utils.js`.
  - `views/clientes/index.php` — variables PHP calculadas por fila (`$titulo_alerta`, etc.) nunca usadas, ya que el diálogo de confirmación es 100% client-side vía `confirmarCambioEstado()`. Eliminadas.
- **Auditoría impeccable de categorías (18/20→20/20)**: `initializeTooltips()` sin `drawCallback` (no sobrevivían a la paginación de DataTables); `exportOptions.columns` de los botones de reporte incluía la columna "Acciones" (solo tiene botones, sin texto exportable); botones de ícono sin `aria-label` explícito.
- **Auditoría impeccable de empresa (17/20)**: `EmpresaController::actualizarAjax()` no validaba sucursales antes de permitir `estado=0` desde el modal de edición — el botón dedicado "cambiar estado" sí validaba, pero el modal lo bypaseaba al incluir su propio `<select>` de Estado. Agregada la misma validación de negocio en `actualizarAjax()`. También corregidos `table-responsive` redundante con DataTables y tooltips sin `drawCallback`.
- **Auditoría impeccable de sucursales (16/20→18/20)**: `exportOptions.columns` incluía la columna Acciones (mismo bug que categorías); tooltips inicializados directo con `.tooltip()` en vez del helper `initializeTooltips()` (sin `placement` fijo, sin `drawCallback`); `table-responsive` redundante con DataTables.
- **`views/usuarios/show.php` mostraba "usuario no tiene permisos específicos asignados" para todo usuario no-admin**: la pestaña Permisos seguía llamando a `AuthorizationService::obtenerPermisosAsignados()`, que lee de `permisousuario` — tabla eliminada por la migración a RBAC. La consulta fallaba silenciosamente (catch + `error_log`) y devolvía `[]` siempre, dando la falsa impresión de que solo los usuarios "viejos" carecían de permisos. Corregido a `obtenerPermisosUsuario()`, que resuelve los permisos por el rol del usuario vía `rolpermiso`; el mensaje pasa a indicar "permisos heredados del rol X".
- **`views/usuarios/index.php` usaba `badge-pill` en los badges de estado (Activo/Inactivo)**, único módulo del proyecto con ese estilo — clientes y productos usan `badge` plano. Quitado `badge-pill` para consistencia visual con el resto de listados.

### Changed

- **Estandarización de Select2 en todo el proyecto**: se centralizó el fix de altura/responsive de Select2 (bootstrap4) en `public/css/core/common.css` (estaba duplicado en `public/css/modules/dashboard/dashboard.css`); `dashboard.js`, `dashboard_supervisor.js`, `dashboard_vendedor.js` y `sucursales/index-sucursales.js` reemplazan `$('.select2').select2({...})` inline por el helper `initializeSelect2()` de `common-utils.js`. Corregido `views/categorias/index.php` y `views/empresa/index.php`, que tenían `$skip_select2 = true` sin darse cuenta de que ya usaban selects sin estilizar; agregada la clase `select2` a los `<select>` de Estado en `sucursales/index.php` y `empresa/index.php` que no la tenían, con inicialización correcta dentro de `shown.bs.modal` (`dropdownParent`) para los que viven en modales.

### Added

- **Sistema de permisos migrado de asignación individual por usuario a control de acceso basado en roles (RBAC)**: se agregan las tablas `rol` (con los 3 roles del sistema: administrador, supervisor, vendedor) y `rolpermiso` (pivot rol↔permiso); `usuarios.idrol` reemplaza a la antigua columna `cargo`, y `permisousuario` (asignación granular por usuario) se elimina por completo — los permisos ahora se administran por rol, no por cuenta individual.
  - Nuevo módulo `views/roles/` (`models/Rol.php`, `controllers/rol/RolController.php`) para crear, renombrar, activar/desactivar y eliminar roles. Un rol de sistema no puede renombrarse ni cambiar su dashboard, no puede eliminarse, y no se puede desactivar el último rol administrador activo (evita lockout) — reglas validadas en el servidor, no solo ocultando opciones en el HTML.
  - Nueva pantalla `views/roles/permisos.php`: matriz rol×permiso con un checkbox por celda, agrupada por categoría; un botón "Guardar" por columna persiste esa columna completa en una transacción. Nadie puede editar los permisos de su propio rol. `views/permisos/index.php` pasa a ser un catálogo de solo lectura con la matriz inversa (qué roles tiene cada permiso). Eliminado `controllers/permisos/cambiar_estado.php` (endpoint huérfano, código muerto).
  - `AuthorizationService` resuelve permisos y estado de administrador contra `rol`/`rolpermiso` en vez de `usuarios.cargo`/`permisousuario`, con memo-cache por request.
  - `views/usuarios/create.php`/`update.php` seleccionan el rol del usuario con un Select2 (en vez de un `<select>` de 3 opciones hardcodeadas) y ya no muestran un checklist de permisos individual — los permisos se heredan del rol. Las validaciones anti-escalada de privilegios ahora se basan en `rol.es_admin`, validando tanto el rol solicitado como el rol actual del usuario objetivo.
  - `index.php` despacha el dashboard según el rol del usuario (resuelto siempre contra la base de datos, nunca contra el dato de sesión) en vez de un `switch` sobre el cargo; toda la lectura de rol en dashboards, sesión, login y listados de usuario se migró de la columna `cargo` a la relación con `rol`.
  - Migración de base de datos aditiva con backfill de `idrol` por nombre de rol y unión de las asignaciones individuales existentes hacia `rolpermiso`, sin pérdida de acceso para ningún usuario, seguida de la limpieza final: `usuarios.cargo` eliminada, `usuarios.idrol` pasa a `NOT NULL`, y `permisousuario` eliminada (con respaldo previo). `schema.sql` actualizado para instalaciones nuevas.
  - Verificado en Playwright con las 3 cuentas demo (administrador, supervisor, vendedor): menús, accesos, dashboards y formularios de usuario se comportan igual que antes de la migración, y los intentos de escalada de privilegios por POST directo (evadiendo el HTML) siguen siendo rechazados.

## [1.1.7] - 2026-08-18

### Added

- **Preselección de cliente al crear una venta desde su ficha**: el botón "Nueva Venta" en `views/clientes/show.php` enlaza a `views/ventas/create.php?cliente=<idcliente>`; `create-venta.js` lee ese parámetro y preselecciona el cliente correspondiente en el formulario si existe entre los disponibles.

### Changed

- **`views/productos/update.php` migrado al formato de cards por sección** usado en `create.php` (1.1.6): reemplaza el formulario monolítico anterior por secciones agrupadas (datos generales, precios/stock, imagen, estado), con la misma card "Vista Previa" dinámica en el sidebar.
- **`public/js/modules/productos/vista-previa-producto.js` (nuevo)**: lógica de la card "Vista Previa" extraída a un archivo compartido entre `create-producto.js` y `update-productos.js` (ambos formularios usan los mismos IDs de campo), evitando duplicar el listener de `input`/`change`.
- **`views/clientes/{create,update,show}.php` migrados al mismo formato de cards por sección** que productos (sin card de Vista Previa — decisión explícita, clientes no tiene un preview visual equivalente al de producto). `views/clientes/index.php` ajustado a la misma línea visual.
- **`views/productos/partials/vista_previa.php` (nuevo)**: markup de la card "Vista Previa" extraído a un partial incluido por `create.php` y `update.php`, mismo criterio de no duplicar HTML entre ambos formularios.
- **`ClienteController::getHistorialCompras($idcliente)` (nuevo)**: delega en `Venta::getPorCliente()`; alimenta la pestaña de historial de compras real en `views/clientes/show.php` (antes placeholder).
- **`confirmarCambioEstado()` (nuevo, `public/js/core/common-utils.js`)**: helper compartido que reemplaza el bloque de confirmación SweetAlert2 + `submitCsrfForm` duplicado en `show-producto.js` e `index-productos.js`/`index-clientes.js` para activar/desactivar registros. Sigue la misma convención de `UsuarioController::cambiarEstadoUsuario()`: el endpoint espera el estado **actual**, no el deseado.
- `ClienteController`: eliminada la dependencia de `ImagenService` (no usada — clientes no maneja subida de imágenes), detectada como código muerto en la auditoría de seguridad de clientes (2026-08-18).

## [1.1.6] - 2026-08-11

### Seguridad

- **Escalada de privilegios en `UsuarioController::guardar()`/`actualizar()`**: el campo `cargo` se tomaba crudo de `$_POST` sin whitelist ni chequeo de rol, permitiendo que cualquier usuario con el permiso granular `usuarios` (no solo `administrador`) se auto-asignara o asignara a otro `cargo=Administrador`. Ahora se valida contra `AuthorizationService::esAdministrador()`. `create.php`/`update.php` deshabilitan además la opción "Administrador" del `<select>` para quien no es admin (defensa en profundidad, no reemplaza la validación server-side).
- Corolario del fix anterior: la validación original solo cubría el cargo _nuevo_ solicitado, dejando sin protección la modificación de una cuenta que _ya_ era Administrador (un no-admin podía degradarla enviando `cargo=Vendedor`, cambiarle la contraseña, o desactivarla vía `cambiarEstadoUsuario()`, evadiendo el check porque el valor nuevo ya no era "Administrador"). Ahora se valida **ambos lados** — cargo nuevo solicitado y cargo actual del registro objetivo — antes de permitir cualquier modificación en `actualizar()` y `cambiarEstadoUsuario()`.

### Fixed

- **Doble-toggle de estado en `views/usuarios/show.php`**: el botón "Activar/Desactivar" enviaba el estado ya invertido (`estadoActual == 1 ? 0 : 1`), pero `UsuarioController::cambiarEstadoUsuario()` espera el estado _actual_ y hace el toggle internamente. El resultado era que el backend volvía a invertirlo y el estado en BD quedaba sin cambios, aunque el mensaje flash indicara lo contrario. Corregido `show-usuario.js` para enviar el estado actual, igual que `index-usuarios.js`.
- Doble escape (`htmlspecialchars()` sobre datos ya escapados por `sanitizarDatos()` al guardar) en `views/usuarios/perfil.php` y `views/usuarios/update.php` — mismo patrón "escape-at-storage" ya documentado para ventas/compras.
- `views/usuarios/{create,update}.php` redirigían con `header('Location: index.php')` (ruta relativa dependiente del directorio actual) en vez de `$URL`, igual que el resto del proyecto.
- Tooltips con `placement: 'auto'` en tablas de acciones (`btn-group` de la última columna) eran inconsistentes cerca de los bordes de la card. `initializeTooltips()` ahora usa `placement: 'top'` fijo.
- Tooltips de `usuarios/index.php`, `ventas/index.php` y `compras/index.php` dejaban de inicializarse tras la primera página del paginador de DataTables; agregado `drawCallback` que reinvoca `initializeTooltips()` en cada redibujado.
- `.btn-group>.btn-sm+.btn-sm` en `common.css` usaba `margin-left: 2px`, rompiendo el empalme sin costuras entre botones que Bootstrap/AdminLTE logra con `-1px`.

### Changed

- Eliminado `UsuarioController::actualizarClavePerfilAjax()`, endpoint de cambio de contraseña de perfil no referenciado (código muerto duplicando el flujo real de `perfil-usuario.js`).
- `views/usuarios/perfil.php`: agregados atributos ARIA (`role="tab"`/`role="tabpanel"`, `aria-controls`, `aria-selected`) a las pestañas de Bootstrap y botón de mostrar/ocultar contraseña en los campos de cambio de clave.
- Eliminada la regla de touch targets duplicada en `public/css/modules/ventas/ventas.css` (`@media (hover: none) and (pointer: coarse)`); ya cubierta globalmente por `common.css` para cualquier `.btn-group>.btn-sm`.

## [1.1.5] - 2026-08-09

### Seguridad

- Eliminado `controllers/compras/actualizar_compra.php`: llamaba a `CompraController::completar()` con permiso y CSRF verificados pero sin el ownership check (comparar `idusuario`) que sí tiene `cambiar_estado_compra.php` — mismo IDOR ya corregido en ventas (1.1.4) y en el resto de compras. Confirmado endpoint huérfano (sin referencias en ningún JS ni vista) antes de eliminarlo.
- `controllers/compras/cambiar_estado_compra.php` ahora verifica que la compra pertenezca al usuario (o rol administrador) antes de completar/cancelar, mismo criterio ya aplicado en ventas.

### Fixed

- Doble escape en `views/compras/show.php` (`usuario_nombre`, `observaciones`, `producto_nombre`, `producto_codigo`): estos campos ya se escapan al guardarse (`sanitizarDatos()`), volver a aplicar `htmlspecialchars()` en la vista producía entidades duplicadas (`&amp;lt;` en vez de `&lt;`).
- `data-productos` en `views/compras/create.php` exponía el array completo de productos (incluyendo inactivos) tal como lo devuelve el modelo; ahora se filtra a productos activos y se proyectan solo los campos que usa el JS del carrito.
- Reemplazado `FILTER_SANITIZE_STRING` (deprecado desde PHP 8.1) por una validación directa en `controllers/compras/cambiar_estado_compra.php`.
- `views/compras/show.php` incluía `header.php` (que ya emite HTML) antes del ownership check; al no ser administrador el `header('Location: index.php')` fallaba silenciosamente (headers ya enviados) y dejaba una página en blanco en vez de redirigir con el mensaje flash. Reordenado para obtener la compra y validar propiedad antes de incluir `header.php`, mismo orden que `views/ventas/show.php`.

### Changed

- `CompraController`: agregados los métodos de cálculo puro `calcularDetalleLinea()`, `calcularDesgloseDetalles()`, `calcularTotales()` (con guarda contra división por cero) y `obtenerInfoEstado()`. `views/compras/show.php` e `views/compras/index.php` ya no calculan subtotales ni el mapeo estado→badge inline; consumen estos métodos.
- `views/compras/create.php` / `create-compra.js`: la tabla de productos ahora clona una fila plantilla oculta (`#fila-base`) en vez de construir el HTML por concatenación de strings, mismo patrón que `views/ventas/create.php`. Quitados los inputs ocultos `totalcompra` y `estado` (ignorados server-side; el total se recalcula siempre en `CompraController::guardar()` y toda compra nueva nace en estado 1).
- `public/css/modules/compras/compras.css`: quitadas las reglas `.d-none`, `.is-invalid`, `.invalid-feedback` e `input[readonly]` por duplicar estilos ya provistos por Bootstrap.
- Corregido el docblock de `CompraController::completar()` para reflejar que es un no-op sin caso de uso actual (ningún flujo del sistema lo invoca).

## [1.1.4] - 2026-07-28

### Fixed

- **IDOR en `controllers/ventas/anular_venta.php`**: solo verificaba el permiso de módulo `'ventas'`, sin comprobar que la venta perteneciera al usuario — un vendedor podía anular la venta de otro cambiando el `id` en el POST. Ahora valida propiedad (o rol administrador) antes de anular, mismo criterio que `views/ventas/show.php`. Agregado `VentaController::obtenerPorId()` para esta verificación.
- **Autoría de venta falsificable**: `VentaController::prepararDatosVenta()` tomaba `idusuario` de `$_POST`, permitiendo atribuir una venta a otro vendedor editando el DOM. Ahora se usa siempre `$_SESSION['usuario_id']`; retirado el input oculto correspondiente en `views/ventas/create.php`.
- **`views/ventas/recibo.php` sin verificación de propiedad**: cualquier usuario con permiso `'ventas'` podía generar el PDF de la venta de otro vendedor cambiando `?id=`. Agregada la misma validación de propiedad que `show.php`.
- **Self-XSS en el modal de confirmación de `create-venta.js`**: el campo "Observaciones" se interpolaba sin escapar en el `html` de SweetAlert2 antes de enviar el formulario. Escapado en el cliente antes de interpolarse.
- Eliminado un `error_log()` sin límite en `views/ventas/index.php` que registraba cada método de pago no reconocido, vector de flood del log del servidor.
- Corregida precedencia rota de `??` en `views/ventas/recibo.php` (`usuario_registro`), que impedía que el fallback se aplicara realmente.

### Changed

- `views/ventas/show.php`: rediseño de layout (columna izquierda = resumen/acciones tipo `sidebar-sticky`, derecha = detalle), siguiendo el mismo patrón ya usado en `usuarios/show.php` y `productos/show.php`. La información general pasó de `form-group` a `list-group-unbordered`, con ícono y total destacado antes de la lista, y los botones Volver/Anular movidos a la misma card.
- Tema visual unificado a `card-info` en las cards de `views/ventas/show.php` (Información General, Método de Pago, Productos Vendidos, Información Adicional).
- Accesibilidad: agregado `aria-live="polite"` a los mensajes dinámicos de `views/ventas/create.php` (`#diferencia-pago`, `#cliente-feedback`) y `aria-label` a los botones de acción ícono-only del historial en `views/ventas/index.php` (ver, anular, imprimir).
- Movida lógica de negocio fuera de las vistas de ventas hacia `VentaController`/`Venta`: `views/ventas/index.php` calculaba el texto/clase de badge del método de pago con un `switch` inline y hacía dos consultas por fila (`tienePagosMixtos()` + `obtenerMetodosPago()`, patrón N+1); `views/ventas/show.php` calculaba subtotal/descuento/total pagado y el mapeo ícono/badge por método de pago directamente en la vista. Ahora `VentaController::index()` adjunta pagos e información de método de pago ya calculada a cada venta (una sola consulta batch vía el nuevo `Venta::getMetodosPagoPorVentas()`), y `VentaController::calcularTotales()`/`obtenerIconoMetodoPago()` encapsulan el resto; las vistas solo consumen los datos ya resueltos.
- `views/ventas/recibo.php` (generación de PDF) calculaba subtotal/descuento/neto por línea de producto, acumulaba subtotal/descuento general, sumaba recibido/cambio de los pagos, y determinaba "pago mixto" con un criterio (`count($pagos) > 1`) distinto y menos correcto que el ya centralizado (contaba pagos, no métodos distintos). Agregados `VentaController::calcularDesgloseDetalles()`, `calcularResumenPagos()` y `esPagoMixto()` (reutilizado también por `calcularInfoMetodoPago()`); verificado que el PDF generado es byte-idéntico en contenido antes/después del refactor.

### Note

- Documentado en `CLAUDE.md` el patrón "escape-at-storage" (`sanitizarDatos()` en los modelos escapa con `htmlspecialchars()` al guardar, no al mostrar) como deuda técnica conocida: las vistas no deben re-escapar esos campos al mostrarlos (produce doble escape), pero cualquier endpoint nuevo que escriba en esas tablas debe pasar por el `sanitizarDatos()` correspondiente para no dejar una vía de XSS almacenado.

## [1.1.3] - 2026-07-26

### Changed

- Extraído el JS inline más grande de 8 vistas a sus propios archivos bajo `public/js/modules/`, siguiendo el patrón `create-[modulo].js`/`update-[modulo].js`/`show-[modulo].js`: `compras/create.php`, `compras/ingresar.php`, `productos/create.php`, `productos/update.php`, `productos/show.php`, `usuarios/show.php`, `dashboard/dashboard_general.php`, `sesiones/index.php`. Los datos que antes se interpolaban con PHP inline ahora viajan por `data-*` attributes o variables `window.*` (`window.productosDisponibles`, `window.APP.currency`, `baseUrl`).
- `create-producto.js` y `update-productos.js` estaban obsoletos (lógica antigua no referenciada por las vistas); reemplazados por la lógica real actualmente en uso.
- Completada la extracción de JS inline en el resto de vistas del proyecto (no quedan bloques `<script>` embebidos en ningún archivo bajo `views/`): índices con acción "cambiar estado" (productos, usuarios, compras, ventas, clientes), vistas "show"/"update" de ventas/compras/clientes, `login/login.php`, y los mensajes trivial de configuración (sucursales, empresa, categorías). Los datos que antes viajaban en variables PHP inline (`window.productosDisponibles`, arrays de clientes/productos) ahora se exponen vía atributos `data-*` en elementos ocultos, leídos con `.data()` de jQuery.
- `views/layouts/header.php`: el script inline que definía `baseUrl`/`window.APP` se reemplazó por meta tags (`app-name`, `app-version`, `app-currency`) y un nuevo archivo `public/js/core/app-globals.js` que las lee al cargar la página.
- `views/layouts/mensajes.php`: el toast de SweetAlert2 para mensajes flash ya no se genera con un `<script>` inline; ahora emite un `<div id="flash-mensaje" data-mensaje="..." data-icono="...">` oculto, leído por un listener agregado a `common-utils.js` (y a `login.js` para la pantalla de login, que no carga `common-utils.js`).
- Estandarizado el mecanismo de carga de JS por módulo: todas las vistas (excepto `login/login.php`, que no usa el layout `header.php`/`footer.php`) declaran `$module_scripts = ['modulo/archivo'];` antes de incluir `header.php`, en vez de mezclar eso con `<script src="...">` manuales al final de la vista. Eliminados comentarios redundantes que solo repetían lo que la línea siguiente ya decía (p. ej. "// Incluir el encabezado...").

- Eliminadas las vistas duplicadas `views/ventas/nueva.php` y `views/compras/ingresar.php` (y sus controladores `nueva_venta.php`/`ingresar_compra.php`), que habían divergido del formulario canónico `create.php` de cada módulo. Todos los enlaces (sidebar, dashboards por rol, `clientes/show.php`, `clientes/update.php`) apuntan ahora a `create.php`.
- El historial de ventas/compras (`views/ventas/index.php`, `views/compras/index.php`) ahora limita el listado a las propias transacciones del usuario cuando no es administrador (`VentaController::index()`/`CompraController::index()` aceptan un `$idusuario` opcional y usan `getPorUsuario()`).
- `views/ventas/show.php` y `views/compras/show.php` verificaban solo el permiso de módulo, no la propiedad del registro: un usuario no administrador podía ver el detalle de la venta/compra de otro usuario adivinando el `?id=` en la URL (IDOR). Ahora se valida que `idusuario` coincida con la sesión salvo que sea administrador.
- Retirados los permisos `nueva_venta`/`nueva_compra`: con el historial ya filtrado por usuario, el permiso `ventas`/`compras` por sí solo cubre tanto crear como ver el propio historial, dejando la separación anterior sin propósito. Migrado en BD el único usuario que dependía solo de `nueva_venta` (ahora tiene `ventas`); los permisos viejos quedaron desactivados (`estado = 0`, no eliminados físicamente) para no romper claves foráneas ni perder el historial de asignación. Simplificados los checks de permiso en `views/ventas/create.php`, `views/compras/create.php`, `views/layouts/header.php`, `views/dashboard/dashboard_general.php`, `views/permisos/index.php` y `AuthorizationService::categoriasPermisos()`.
- Corregido `views/empresa/index.php`: exigía el permiso `'empresas'` (plural) mientras el resto de la app (sidebar, dashboard) chequea `'empresa'` (singular) para mostrar el enlace — un mismatch de nombres que podía dejar a un usuario con el permiso visible en el menú pero sin acceso real a la página. Unificado a `'empresa'`; verificado contra la BD que no existía ninguna fila `permiso` llamada `'empresas'`, así que no hubo asignaciones huérfanas que migrar.

### Fixed

- `views/ventas/create.php`: el formulario usa `novalidate` pero solo validaba en cliente la selección de cliente antes de enviar; cantidad/precio de los productos no tenían ninguna validación real pese a marcar `.invalid-feedback` en el markup. Agregada validación real en `create-venta.js` (`validarFilasProductos()`), que marca `is-invalid` en cantidad/precio inválidos y bloquea el envío con un aviso, en vez de dejar que el usuario se entere recién tras el POST al servidor.
- El buscador de cliente en `views/ventas/create.php` (`#buscar-cliente`/`#sugerencias-clientes`) era un dropdown de sugerencias sólo usable con mouse. Convertido al patrón combobox ARIA (`role="combobox"`/`role="listbox"`/`role="option"`, `aria-expanded`, `aria-activedescendant`) con navegación por teclado (flechas, Enter, Escape) en `create-venta.js`. De paso, el render de cada sugerencia usaba `innerHTML` con datos de cliente (editables en BD) sin escapar — cambiado a construcción de nodos DOM (`textContent`) para evitar XSS almacenado.
- `views/ventas/index.php` y `views/ventas/show.php` mostraban el símbolo de moneda hardcodeado como `"Bs."` en vez de usar `$appCurrency`, a diferencia de `create.php` que ya lo hacía bien — quedaban desactualizados si `APP_CURRENCY` cambiaba en `.env`. Unificado a `$appCurrency` en ambas vistas.
- Los selects de método de pago en `views/ventas/create.php` (`#metodopago-unico` y `.select-metodo-pago` del pago mixto) usaban `<select class="form-control">` plano. Ahora usan Select2 (clase `select2` + `initializeSelect2()` de `common-utils.js`, la utilidad compartida del resto de la app) para consistencia visual con los demás formularios; el `$skip_select2` que se había agregado en un pase anterior de esta misma sesión quedó revertido porque ahora sí hay `<select class="select2">` reales en la vista. Los selects agregados dinámicamente en modo pago mixto (`agregarMetodoPago()`) se inicializan individualmente al insertarse.
- `public/js/modules/ventas/index-ventas.js` tenía handlers (`.btn-imprimir-ticket`, `#btn-filtrar-fechas`, `#fecha_inicio`, `#fecha_fin`, `#btn-restablecer-filtros`) apuntando a elementos que no existen en `views/ventas/index.php` — código muerto que nunca se ejecutaba. Eliminado junto con una inicialización duplicada de tooltips.
- `views/ventas/index.php` tenía un `<style>` inline con `.badge-purple` hardcodeado (color plano, sin equivalente en la paleta de AdminLTE) — extraído a `public/css/modules/ventas/ventas.css`, cargado vía `$module_styles` (mismo mecanismo que `dashboard.css`), consistente con que el resto del proyecto ya no tiene bloques `<style>` embebidos en las vistas de este módulo.
- Los botones de acción (ver/anular/imprimir) de la tabla de historial en `views/ventas/index.php` usan `btn-sm`, por debajo del mínimo de 44x44px recomendado por WCAG 2.5.5 (Target Size) para uso táctil. Agregada una regla en `ventas.css` que amplía el área táctil solo bajo `@media (hover: none) and (pointer: coarse)`, sin afectar la densidad de la tabla en desktop.
- La validación de cantidad/precio de `views/ventas/create.php` marcaba `is-invalid` visualmente pero no lo comunicaba a lectores de pantalla. Agregado `aria-invalid`/`aria-describedby` (vinculado al `.invalid-feedback` de cada fila con un id único por producto) en `create-venta.js`, sincronizado tanto en la validación de envío (`validarFilasProductos()`) como en los listeners `input` de cada fila.
- `apellidomaterno` (usuarios y clientes) se guardaba como cadena vacía `''` en vez de `NULL` cuando el campo se dejaba en blanco, pese a que la columna es nullable. Corregido en `ClienteController`, `UsuarioController` y el binding PDO de `models/Usuario.php` (antes bindeaba siempre como `PDO::PARAM_STR`).

## [1.1.2] - 2026-07-22

### Changed

- Vistas de creación/edición de usuarios: cada sección del formulario pasa a tener su propia tarjeta independiente en vez de un único card con `fieldset` anidados.
- Vista de detalle de usuario rediseñada al estilo de perfil de AdminLTE, con el contenido organizado en pestañas.
- Columna de guía/perfil de las vistas de usuarios ahora permanece visible al hacer scroll (`.sidebar-sticky` en `common.css`).

### Added

- Regla global en `common.css` para que las pestañas inactivas de cualquier card con tabs (patrón de vistas "show") usen el color info en vez del primary por defecto de AdminLTE.

### Fixed

- Caché obsoleta de `common.css` y de los CSS por módulo: ahora versionados por query string igual que el resto de assets.

### Performance

- Carga de DataTables/Select2 (`$skip_datatables`/`$skip_select2`) ajustada en todas las vistas de todos los módulos según lo que cada una realmente usa.

## [1.1.1] - 2026-07-19

### Fixed

- Dashboard general: reemplazados los datos de ejemplo hardcodeados por datos reales vía el endpoint `get_general_dashboard_data.php` (inventario, actividad reciente, clientes recientes), respetando los permisos granulares por sección.
- Accesibilidad del login: labels asociados a los campos, botón de mostrar/ocultar contraseña convertido a `<button>` real, mensajes de error inline, landmark `<main>`, sin demoras artificiales antes de enviar el formulario.
- Accesibilidad del dashboard (los 4 roles): `aria-live` en KPIs y secciones cargadas por AJAX, `aria-hidden` en íconos decorativos, `aria-label` en botones de colapsar panel y en gráficos (`<canvas>`), jerarquía de encabezados corregida.
- XSS en el dashboard general: escape de datos de clientes antes de insertarlos en el DOM.
- Landmark `<main>` agregado al layout compartido (`header.php`/`footer.php`), beneficiando a todas las vistas autenticadas.

### Changed

- CSS de los 3 dashboards por rol (administrador, supervisor, vendedor) consolidado en una hoja compartida (`dashboard.css`), eliminando duplicación y unificando breakpoints responsive y estilos de barras de progreso.
- Toggles de visibilidad (fechas personalizadas, detalle de inventario) migrados de `style="display"` inline a la clase utilitaria `.d-none`.
- Estructura de encabezado de página estandarizada (`<section class="content-header">`) en los 4 dashboards.

### Performance

- Chart.js ya no se carga globalmente en el layout: solo se incluye en los 3 dashboards que efectivamente lo usan.

## [1.1.0] - 2026-07-12

### Security

- Rate limiting en el login: bloqueo temporal por cuenta y por IP tras exceder intentos fallidos, para mitigar fuerza bruta y credential stuffing.

## [1.0.1] - 2026-07-05

### Security

- Protección CSRF consistente en todos los formularios y endpoints de escritura.
- Corrección de broken access control en scripts de acción sin verificación de sesión.
- Enforcement de permisos granulares a nivel de endpoint, no solo de vista.
- Corrección de manipulación de totales de venta: el total se recalcula en servidor.
- Validación real del tipo de archivo en la subida de imágenes.
- Corrección de XSS reflejado en el header al mostrar datos del usuario.
- Acciones destructivas (desactivar, anular, cerrar sesión) migradas de GET a POST con CSRF.

### Fixed

- El recibo de una venta anulada ya no corta la ejecución abruptamente; ahora muestra un aviso claro.
- Botón de imprimir comprobante deshabilitado para ventas anuladas.

### Technical

- Assets estáticos versionados por query string para evitar caché obsoleto tras despliegues.

## [1.0.0] - 2026-07-01

### Added

- Lanzamiento funcional base del FlowPOS open source.
- Módulo de **ventas** con detalle por ítems y pagos mixtos.
- Módulo de **compras** con impacto en inventario.
- Gestión de **inventario y catálogo** de productos y categorías.
- Gestión de **clientes** y **usuarios** con roles y estructura empresa/sucursal.
- Sistema de **permisos granulares** por usuario.
- Dashboards y vistas operativas por módulo.
- Generación de comprobantes **PDF** (sin valor fiscal) mediante TCPDF.
- Registro de auditoría de **sesiones de usuario**.

### Security

- Protección de vistas autenticadas por sesión y por rol.
- Protección CSRF con generación y verificación de tokens.
- Capa de autorización por permisos aplicada también en los endpoints de acción.
- Reglas de integridad en base de datos (claves foráneas, `UNIQUE`, `CHECK`).

### Technical

- Arquitectura MVC clásica en PHP sin framework y sin paso de build.
- Configuración por variables de entorno (`.env`).
- Compatibilidad con PHP 7.4+, MariaDB/MySQL y frontend AdminLTE/Bootstrap.

[1.2.4]: https://github.com/WorkTeam01/FlowPOS/compare/1.2.3...1.2.4
[1.2.3]: https://github.com/WorkTeam01/FlowPOS/compare/1.2.2...1.2.3
[1.2.2]: https://github.com/WorkTeam01/FlowPOS/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/WorkTeam01/FlowPOS/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.7...1.2.0
[1.1.7]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.6...1.1.7
[1.1.6]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.5...1.1.6
[1.1.5]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.4...1.1.5
[1.1.4]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.3...1.1.4
[1.1.3]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.2...1.1.3
[1.1.2]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/WorkTeam01/FlowPOS/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/WorkTeam01/FlowPOS/compare/1.0.1...1.1.0
[1.0.1]: https://github.com/WorkTeam01/FlowPOS/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/WorkTeam01/FlowPOS/releases/tag/1.0.0
