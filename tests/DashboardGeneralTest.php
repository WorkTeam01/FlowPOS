<?php

/**
 * Los contadores y listas recientes del dashboard general salen de consultas
 * acotadas y dan lo mismo que las listas completas.
 *
 *   php tests/DashboardGeneralTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Cliente.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */
vaciarTablas($pdo, ['venta', 'cliente', 'producto', 'categoria', 'usuarios']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'categoria', ['idcategoria' => 9001, 'nombre' => 'TEST a', 'estado' => 1]);
insertarFila($pdo, 'categoria', ['idcategoria' => 9002, 'nombre' => 'TEST b', 'estado' => 0]);
// stock 0 bajo mínimo 5 activo; el inactivo y el que supera el mínimo no cuentan.
foreach ([[9001, 0, 1], [9002, 0, 0], [9003, 9, 1]] as [$id, $stock, $estado]) {
    insertarFila($pdo, 'producto', [
        'idproducto' => $id,
        'codigo' => "TEST-$id",
        'nombre' => "TEST $id",
        'stock' => $stock,
        'stockminimo' => 5,
        'stockmaximo' => 100,
        'preciocompra' => 1,
        'precioventa' => 2,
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
    'correo' => 'test-dash@example.invalid',
    'idrol' => 1,
    'clave' => 'x',
    'estado' => 1,
]);
for ($i = 1; $i <= 6; $i++) {
    insertarFila($pdo, 'venta', ['idventa' => 9000 + $i, 'idusuario' => 7, 'estado' => 1, 'totalventa' => $i, 'fechacreacion' => '2001-01-01 10:00:00']);
    insertarFila($pdo, 'cliente', ['idcliente' => 9000 + $i, 'nombres' => "TEST $i", 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => "TEST-C$i", 'genero' => 'M', 'estado' => 1]);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$producto = new Producto();
$venta = new Venta();
$cliente = new Cliente();

verificar('contarTodos = count(getAll)', count($producto->getAll()), $producto->contarTodos());
verificar('contarTodos', 3, $producto->contarTodos());
verificar('contarStockBajo = count(getStockBajo)', count($producto->getStockBajo()), $producto->contarStockBajo());
verificar('contarStockBajo', 1, $producto->contarStockBajo());
verificar('contarTodas = count(getAll)', count((new Categoria())->getAll()), (new Categoria())->contarTodas());
verificar('contarTodas', 2, (new Categoria())->contarTodas());

$ids = fn($f, $k) => array_column($f, $k);
verificar('ventas recientes = las 4 primeras de getAll', $ids(array_slice($venta->getAll(), 0, 4), 'idventa'), $ids($venta->getRecientes(4), 'idventa'));
verificar('ventas recientes: 4 filas', 4, count($venta->getRecientes(4)));
verificar('clientes recientes = los 4 primeros de getAll', $ids(array_slice($cliente->getAll(), 0, 4), 'idcliente'), $ids($cliente->getRecientes(4), 'idcliente'));

vaciarTablas($pdo, ['venta', 'cliente', 'producto', 'categoria', 'usuarios']);
terminarTests();
