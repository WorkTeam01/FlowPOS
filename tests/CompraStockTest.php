<?php

/**
 * Compras: cancelar revierte el stock solo si la mercadería sigue disponible, una
 * cancelada no se reactiva y no se compran productos inactivos.
 *
 *   php tests/CompraStockTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Compra.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

vaciarTablas($pdo, ['detallecompra', 'compra', 'producto', 'categoria', 'usuarios']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'categoria', ['idcategoria' => 9001, 'nombre' => 'TEST categoria', 'estado' => 1]);
foreach ([9001 => 1, 9002 => 0] as $id => $estado) {
    insertarFila($pdo, 'producto', [
        'idproducto' => $id,
        'codigo' => "TEST-$id",
        'nombre' => "TEST producto $id",
        'stock' => 0,
        'stockminimo' => 1,
        'stockmaximo' => 100,
        'preciocompra' => 5.00,
        'precioventa' => 10.00,
        'idcategoria' => 9001,
        'estado' => $estado,
    ]);
}
insertarFila($pdo, 'usuarios', [
    'idusuario' => 7,
    'nombre' => 'TEST',
    'apellidopaterno' => 'TEST',
    'tipodocumento' => 'CI',
    'numdocumento' => 'TEST-7',
    'correo' => 'test-compra@example.invalid',
    'idrol' => 1,
    'clave' => 'x',
    'estado' => 1,
]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$stock = fn() => (int) Conexion::getInstance()->getConnection()->query('SELECT stock FROM producto WHERE idproducto = 9001')->fetchColumn();
$estadoCompra = fn($id) => (int) Conexion::getInstance()->getConnection()->query("SELECT estado FROM compra WHERE idcompra = $id")->fetchColumn();
$datos = fn($idproducto) => [
    'idusuario' => 7,
    'fechacompra' => '2001-01-01 10:00:00',
    'observaciones' => null,
    'totalcompra' => 50,
    'estado' => 1,
    'detalles' => [['idproducto' => $idproducto, 'cantidad' => 10, 'preciocompra' => 5]],
];

$compra = new Compra();

$id1 = $compra->crear($datos(9001));
verificar('compra de producto activo se registra', true, (bool) $id1);
verificar('el stock sube', 10, $stock());

// Se vendieron 4: quedan 6, menos de los 10 que entraron.
$pdo->exec('UPDATE producto SET stock = 6 WHERE idproducto = 9001');
verificar('cancelar con stock ya vendido se rechaza', false, $compra->cancelar($id1));
verificar('mensaje de negocio', 'No se puede cancelar la compra: parte de la mercadería ya fue vendida', $compra->getLastError());
verificar('el stock no cambia', 6, $stock());
verificar('la compra sigue activa', 1, $estadoCompra($id1));

$pdo->exec('UPDATE producto SET stock = 10 WHERE idproducto = 9001');
verificar('cancelar con el stock completo funciona', true, $compra->cancelar($id1));
verificar('el stock vuelve a cero', 0, $stock());
verificar('la compra queda cancelada', 0, $estadoCompra($id1));

verificar('una cancelada no se reactiva', true, $compra->actualizarEstado($id1, 1));
verificar('sigue cancelada', 0, $estadoCompra($id1));

verificar('comprar un producto inactivo se rechaza', false, $compra->crear($datos(9002)));
verificar('mensaje de producto inactivo', 'Hay productos inactivos o inexistentes en la compra', $compra->getLastError());
verificar('no queda compra a medias', 1, (int) $pdo->query('SELECT COUNT(*) FROM compra')->fetchColumn());

vaciarTablas($pdo, ['detallecompra', 'compra', 'producto', 'categoria', 'usuarios']);
terminarTests();
