<?php

/**
 * El recibo muestra la sucursal del vendedor que registró la venta; si no tiene
 * ninguna asignada, la primera.
 *
 *   php tests/VentaReciboSucursalTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Venta.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

vaciarTablas($pdo, ['pagoventa', 'detalleventa', 'venta', 'usuarios', 'sucursal', 'empresa']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'empresa', ['idempresa' => 9001, 'nombre' => 'TEST empresa', 'nit' => 'TEST', 'direccion' => 'TEST', 'telefono' => 'TEST', 'email' => 'test@example.invalid', 'imagen' => '', 'estado' => 1]);
insertarFila($pdo, 'sucursal', ['idsucursal' => 9001, 'idempresa' => 9001, 'nombre' => 'TEST primera', 'estado' => 1]);
insertarFila($pdo, 'sucursal', ['idsucursal' => 9002, 'idempresa' => 9001, 'nombre' => 'TEST segunda', 'estado' => 1]);
foreach ([7 => 9002, 8 => null] as $id => $suc) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id,
        'nombre' => 'TEST',
        'apellidopaterno' => 'TEST',
        'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id",
        'correo' => "test-recibo$id@example.invalid",
        'idrol' => 1,
        'clave' => 'x',
        'estado' => 1,
        'idsucursal' => $suc,
    ]);
    insertarFila($pdo, 'venta', ['idventa' => 9000 + $id, 'idusuario' => $id, 'estado' => 1, 'totalventa' => 10, 'fechacreacion' => '2001-01-01 10:00:00']);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$venta = new Venta();
verificar('vendedor con sucursal: la suya', 'TEST segunda', $venta->getById(9007)['sucursal']['nombre_sucursal'] ?? null);
verificar('vendedor sin sucursal: la primera', 'TEST primera', $venta->getById(9008)['sucursal']['nombre_sucursal'] ?? null);

// La venta fija su sucursal al crearse: mover al vendedor después no cambia el recibo anterior.
$pagos = [['metodopago' => 'efectivo', 'monto' => 10, 'pagorecibido' => 10, 'cambio' => 0]];
$pdo->exec('UPDATE usuarios SET idsucursal = 9001 WHERE idusuario = 7');
$idA = $venta->crear([
    'idcliente' => null, 'idusuario' => 7, 'totalventa' => 0, 'observacion' => 'TEST', 'estado' => 1,
    'detalles' => [], 'pagos' => $pagos,
]);
verificar('crear: devuelve el id', true, (int) $idA > 0);
verificar('crear: guarda la sucursal vigente', 9001, (int) $pdo->query("SELECT idsucursal FROM venta WHERE idventa = " . (int) $idA)->fetchColumn());

$pdo->exec('UPDATE usuarios SET idsucursal = 9002 WHERE idusuario = 7');
verificar('venta anterior conserva la sucursal original', 'TEST primera', $venta->getById($idA)['sucursal']['nombre_sucursal'] ?? null);

$idB = $venta->crear([
    'idcliente' => null, 'idusuario' => 7, 'totalventa' => 0, 'observacion' => 'TEST', 'estado' => 1,
    'detalles' => [], 'pagos' => $pagos,
]);
verificar('venta nueva muestra la sucursal nueva', 'TEST segunda', $venta->getById($idB)['sucursal']['nombre_sucursal'] ?? null);

// Venta heredada sin sucursal: cae a la sucursal actual del vendedor.
$pdo->exec('UPDATE venta SET idsucursal = NULL WHERE idventa = 9007');
$pdo->exec('UPDATE usuarios SET idsucursal = 9001 WHERE idusuario = 7');
verificar('venta con idsucursal NULL usa la sucursal actual del vendedor', 'TEST primera', $venta->getById(9007)['sucursal']['nombre_sucursal'] ?? null);

vaciarTablas($pdo, ['pagoventa', 'detalleventa', 'venta', 'usuarios', 'sucursal', 'empresa']);
terminarTests();
