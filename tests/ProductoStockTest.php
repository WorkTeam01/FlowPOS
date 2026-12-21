<?php

/**
 * Edición de producto: el ajuste de stock relativo (stock_delta) nunca deja el stock
 * bajo cero; se rechaza con un mensaje de negocio y no se confunde con "sin cambios".
 *
 *   php tests/ProductoStockTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Producto.php';

const ID_CAT = 9101;
const ID_PROD = 9101;

function limpiarMarcador(PDO $pdo)
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('DELETE FROM producto WHERE idproducto = ' . ID_PROD . " AND codigo = 'TEST-PSTK-1'");
    $pdo->exec('DELETE FROM categoria WHERE idcategoria = ' . ID_CAT . " AND nombre = 'TEST-PSTK categoria'");
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

/** @var PDO $pdo Lo define tests/bootstrap.php. */

limpiarMarcador($pdo);
insertarFila($pdo, 'categoria', ['idcategoria' => ID_CAT, 'nombre' => 'TEST-PSTK categoria', 'estado' => 1]);
insertarFila($pdo, 'producto', [
    'idproducto' => ID_PROD, 'codigo' => 'TEST-PSTK-1', 'nombre' => 'TEST-PSTK producto', 'stock' => 5,
    'stockminimo' => 1, 'stockmaximo' => 100, 'preciocompra' => 5.00, 'precioventa' => 10.00,
    'idcategoria' => ID_CAT, 'estado' => 1,
]);

$stock = fn() => (int) $pdo->query('SELECT stock FROM producto WHERE idproducto = ' . ID_PROD)->fetchColumn();
$fijar = fn($n) => $pdo->exec("UPDATE producto SET stock = $n WHERE idproducto = " . ID_PROD);

// Mismos valores que la fila para que el único cambio posible sea el stock.
$datos = fn(array $extra) => $extra + [
    'idcategoria' => ID_CAT, 'codigo' => 'TEST-PSTK-1', 'nombre' => 'TEST-PSTK producto', 'descripcion' => null,
    'stockminimo' => 1, 'stockmaximo' => 100, 'precioventa' => '10.00', 'preciocompra' => '5.00',
    'imagen' => null, 'estado' => 1,
];

$producto = new Producto();

// Formulario abierto con stock 10; mientras tanto se vendieron 5 y el usuario guardó 0 (delta -10).
verificar('delta que dejaría stock negativo se rechaza', false, $producto->actualizar(ID_PROD, $datos(['stock' => 0, 'stock_delta' => -10])));
verificar('mensaje de negocio', 'El stock cambió desde que abrió el formulario; no alcanza para aplicar el ajuste. Recargue la página.', $producto->getLastError());
verificar('el mensaje no se oculta como error de BD', 0, preg_match('/SQLSTATE|PDOException|constraint|syntax|SQL|table|column/i', $producto->getLastError()));
verificar('el stock queda en 5', 5, $stock());

verificar('delta positivo', true, $producto->actualizar(ID_PROD, $datos(['stock' => 8, 'stock_delta' => 3])));
verificar('stock tras +3', 8, $stock());

verificar('delta que deja exactamente 0', true, $producto->actualizar(ID_PROD, $datos(['stock' => 0, 'stock_delta' => -8])));
verificar('stock en 0', 0, $stock());

$fijar(5);
verificar('sin delta: stock absoluto', true, $producto->actualizar(ID_PROD, $datos(['stock' => 12])));
verificar('stock absoluto aplicado', 12, $stock());

// UPDATE sin ningún valor distinto: rowCount() es 0 pero no es un error.
verificar('delta 0 sin cambios no es error', true, $producto->actualizar(ID_PROD, $datos(['stock' => 12, 'stock_delta' => 0])));
verificar('sin cambios con stock absoluto no es error', true, $producto->actualizar(ID_PROD, $datos(['stock' => 12])));
verificar('el stock sigue en 12', 12, $stock());

limpiarMarcador($pdo);
verificar('sin filas con el marcador', 0, (int) $pdo->query("SELECT COUNT(*) FROM producto WHERE codigo = 'TEST-PSTK-1'")->fetchColumn());
terminarTests();
