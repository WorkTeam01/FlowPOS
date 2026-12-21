<?php

/**
 * Barreras de negocio de la anulación de ventas (VentaController::anularComo):
 * permiso del módulo, rol, propiedad de la venta y doble envío sin reponer el stock dos veces.
 *
 *   php tests/VentaAnularTest.php
 */

require_once __DIR__ . '/bootstrap.php';
// session.php define mensajeErrorSeguro() y arranca la sesión; debe cargarse antes de cualquier salida.
require_once __DIR__ . '/../views/layouts/session.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../services/AuthorizationService.php';
require_once __DIR__ . '/../controllers/ventas/VentaController.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

$tablas = ['pagoventa', 'detalleventa', 'venta', 'producto', 'categoria', 'rolpermiso', 'permiso', 'usuarios', 'rol'];
vaciarTablas($pdo, $tablas);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

insertarFila($pdo, 'rol', ['idrol' => 9201, 'nombre' => 'TEST admin', 'es_admin' => 1, 'estado' => 1]);
insertarFila($pdo, 'rol', ['idrol' => 9202, 'nombre' => 'TEST con ventas', 'es_admin' => 0, 'estado' => 1]);
insertarFila($pdo, 'rol', ['idrol' => 9203, 'nombre' => 'TEST sin permisos', 'es_admin' => 0, 'estado' => 1]);
insertarFila($pdo, 'permiso', ['idpermiso' => 9201, 'nombre' => 'ventas', 'estado' => 1]);
insertarFila($pdo, 'rolpermiso', ['idrolpermiso' => 9201, 'idrol' => 9202, 'idpermiso' => 9201]);

// El nombre del rol de sesión se pasa aparte; el permiso sale del rol de la BD.
foreach ([9201 => 9201, 9202 => 9202, 9203 => 9202, 9204 => 9203] as $id => $idrol) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id, 'nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id", 'correo' => "test-anular-$id@example.invalid",
        'idrol' => $idrol, 'clave' => 'x', 'estado' => 1,
    ]);
}
const ADMIN = 9201, SUPERVISOR = 9202, VENDEDOR = 9203, SIN_PERMISO = 9204;

insertarFila($pdo, 'categoria', ['idcategoria' => 9201, 'nombre' => 'TEST categoria', 'estado' => 1]);
insertarFila($pdo, 'producto', [
    'idproducto' => 9201, 'codigo' => 'TEST-9201', 'nombre' => 'TEST producto', 'stock' => 100,
    'stockminimo' => 1, 'stockmaximo' => 1000, 'preciocompra' => 5.00, 'precioventa' => 10.00,
    'idcategoria' => 9201, 'estado' => 1,
]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$stock = fn() => (int) $pdo->query('SELECT stock FROM producto WHERE idproducto = 9201')->fetchColumn();
$estado = fn($id) => (int) $pdo->query("SELECT estado FROM venta WHERE idventa = $id")->fetchColumn();

$modelo = new Venta();
$vender = fn($idusuario) => $modelo->crear([
    'idcliente' => null, 'idusuario' => $idusuario, 'totalventa' => 20, 'observacion' => null, 'estado' => 1,
    'detalles' => [['idproducto' => 9201, 'cantidad' => 2, 'precioventa' => 10, 'descuento' => 0]],
    'pagos' => [['metodopago' => 'qr', 'monto' => 20, 'pagorecibido' => 20, 'cambio' => 0]],
]);

$controller = new VentaController();
$MOTIVO = 'Error de cobro';
$auditoria = fn($id) => $pdo->query("SELECT idusuario_anula, fecha_anulacion, motivo_anulacion FROM venta WHERE idventa = $id")->fetch(PDO::FETCH_ASSOC);

$ventaVendedor = $vender(VENDEDOR);
$ventaSupervisor = $vender(SUPERVISOR);
$ventaAjena = $vender(SUPERVISOR);
$ventaSinPermiso = $vender(SIN_PERMISO);
verificar('stock tras 4 ventas de 2', 92, $stock());

$r = $controller->anularComo($ventaVendedor, VENDEDOR, 'vendedor');
verificar('vendedor: rechazado', false, $r['success']);
verificar('vendedor: mensaje', 'Su rol no permite anular ventas. Solicítelo a un supervisor.', $r['message']);
verificar('vendedor: la venta sigue activa', 1, $estado($ventaVendedor));
verificar('vendedor: el stock no cambia', 92, $stock());

$r = $controller->anularComo($ventaSinPermiso, SIN_PERMISO, 'supervisor');
verificar('sin permiso ventas: rechazado', false, $r['success']);
verificar('sin permiso ventas: mensaje', 'No tiene permisos para realizar esta acción.', $r['message']);
verificar('sin permiso ventas: la venta sigue activa', 1, $estado($ventaSinPermiso));

// Venta de otro usuario (la del vendedor) anulada por un supervisor no administrador.
$r = $controller->anularComo($ventaVendedor, SUPERVISOR, 'supervisor');
verificar('supervisor sobre venta ajena: rechazado', false, $r['success']);
verificar('supervisor sobre venta ajena: mensaje', 'No tiene permisos para anular esta venta.', $r['message']);
verificar('supervisor sobre venta ajena: sigue activa', 1, $estado($ventaVendedor));
verificar('supervisor sobre venta ajena: stock intacto', 92, $stock());

$r = $controller->anularComo(999999, SUPERVISOR, 'supervisor');
verificar('venta inexistente: rechazada', false, $r['success']);

foreach (['vacío' => '', 'solo espacios' => "  \t\n ", 'largo 256' => str_repeat('a', 256), 'largo 256 multibyte' => str_repeat('ñ', 256)] as $caso => $m) {
    $r = $controller->anularComo($ventaSupervisor, SUPERVISOR, 'supervisor', $m);
    verificar("motivo $caso: rechazado", false, $r['success']);
    verificar("motivo $caso: la venta sigue activa", 1, $estado($ventaSupervisor));
    verificar("motivo $caso: stock intacto", 92, $stock());
    verificar("motivo $caso: sin datos de anulación", [null, null, null], array_values($auditoria($ventaSupervisor)));
}
$r = $controller->anularComo($ventaSupervisor, SUPERVISOR, 'supervisor', '');
verificar('motivo vacío: mensaje', 'Debe indicar el motivo de la anulación.', $r['message']);
$r = $controller->anularComo($ventaSupervisor, SUPERVISOR, 'supervisor', str_repeat('a', 256));
verificar('motivo largo: mensaje', 'El motivo no puede superar 255 caracteres.', $r['message']);

// Motivo con caracteres especiales y emoji: se guarda crudo (se escapa al mostrar) y sin los espacios de los bordes.
$MOTIVO_RARO = '<b>&"\' emoji 😀 ñ';
$r = $controller->anularComo($ventaSupervisor, SUPERVISOR, 'supervisor', "  $MOTIVO_RARO  ");
verificar('supervisor sobre venta propia: OK', true, $r['success']);
verificar('supervisor sobre venta propia: queda anulada', 0, $estado($ventaSupervisor));
verificar('supervisor sobre venta propia: repone el stock una vez', 94, $stock());
$primera = $auditoria($ventaSupervisor);
verificar('anulación: idusuario_anula es quien anuló', SUPERVISOR, (int) $primera['idusuario_anula']);
verificar('anulación: fecha_anulacion registrada', true, $primera['fecha_anulacion'] !== null);
verificar('anulación: motivo guardado crudo', $MOTIVO_RARO, $primera['motivo_anulacion']);

$g = $modelo->getById($ventaSupervisor);
verificar('getById: nombre de quien anuló', 'TEST', $g['anula_nombre']);
verificar('getById: apellido de quien anuló', 'TEST', $g['anula_apellido']);

// Segundo envío con otro motivo y otro usuario: no pisa los datos de la primera anulación.
$r = $controller->anularComo($ventaSupervisor, ADMIN, 'administrador', 'Otro motivo');
verificar('doble envío: rechazado', false, $r['success']);
verificar('doble envío: no repone el stock otra vez', 94, $stock());
verificar('doble envío: conserva los datos de la primera anulación', $primera, $auditoria($ventaSupervisor));

$r = $controller->anularComo($ventaAjena, ADMIN, 'administrador', str_repeat('ñ', 255));
verificar('administrador sobre venta ajena: OK (255 caracteres multibyte)', true, $r['success']);
verificar('administrador sobre venta ajena: queda anulada', 0, $estado($ventaAjena));
verificar('administrador sobre venta ajena: repone el stock', 96, $stock());
$a = $auditoria($ventaAjena);
verificar('administrador sobre venta ajena: queda como quien anuló', ADMIN, (int) $a['idusuario_anula']);
verificar('administrador sobre venta ajena: motivo de 255 guardado completo', str_repeat('ñ', 255), $a['motivo_anulacion']);

// Una venta nunca anulada no tiene datos de anulación.
verificar('venta activa: sin datos de anulación', [null, null, null], array_values($auditoria($ventaVendedor)));
$g = $modelo->getById($ventaVendedor);
verificar('getById de venta activa: sin nombre de quien anuló', null, $g['anula_nombre']);

vaciarTablas($pdo, $tablas);
terminarTests();
