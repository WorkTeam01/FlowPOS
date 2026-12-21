<?php

/**
 * Rango de fechas de los listados de ventas y compras: el defecto son los últimos 30 días
 * (hoy incluido), un rango explícito lo reemplaza, "todo" quita el límite y una fecha
 * inválida vuelve al defecto.
 *
 *   php tests/ListadoRangoTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../services/RangoFechas.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Compra.php';

$pdo = Conexion::getInstance()->getConnection(); // ya apunta a flowpos_test (bootstrap)

const MARCA = 'TEST-LISTADO-RANGO';
$hoy = new DateTimeImmutable('today');
$dia = fn($atras, $hora = '12:00:00') => $hoy->modify("-$atras days")->format('Y-m-d') . ' ' . $hora;

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'usuarios', [
    'idusuario' => 9401, 'nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-9401',
    'correo' => 'test-listado-rango@example.invalid', 'idrol' => 1, 'clave' => 'x', 'estado' => 1,
]);
insertarFila($pdo, 'usuarios', [
    'idusuario' => 9402, 'nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-9402',
    'correo' => 'test-listado-rango2@example.invalid', 'idrol' => 1, 'clave' => 'x', 'estado' => 1,
]);

// id => [fecha, estado, usuario]
$casos = [
    9401 => [$dia(0, '23:59:59'), 1, 9401],  // borde final: hoy a las 23:59:59
    9402 => [$dia(29, '00:00:00'), 1, 9401], // borde inicial: el día 30 contando hoy
    9403 => [$dia(30, '23:59:59'), 1, 9401], // un segundo antes del borde: fuera
    9404 => [$dia(30, '00:00:00'), 1, 9401], // hace exactamente 30 días: fuera
    9405 => [$dia(400), 1, 9401],            // antigua
    9406 => [$dia(5), 0, 9401],              // anulada dentro del rango: se sigue viendo
    9407 => [$dia(5), 1, 9402],              // de otro usuario
    9408 => [$dia(200), 0, 9401],            // anulada antigua
];
foreach ($casos as $id => [$fecha, $estado, $usuario]) {
    insertarFila($pdo, 'venta', [
        'idventa' => $id, 'idusuario' => $usuario, 'totalventa' => 10, 'fechacreacion' => $fecha,
        'estado' => $estado, 'observacion' => MARCA,
    ]);
    insertarFila($pdo, 'compra', [
        'idcompra' => $id, 'idusuario' => $usuario, 'fechacompra' => $fecha, 'totalcompra' => 10,
        'estado' => $estado, 'observaciones' => MARCA,
    ]);
}

$ids = fn(array $filas, $col) => array_values(array_filter(
    array_map('intval', array_column($filas, $col)),
    fn($i) => $i >= 9401 && $i <= 9499
));
$ordenados = function (array $v) { sort($v); return $v; };

$venta = new Venta();
$compra = new Compra();
$defecto = RangoFechas::resolver([]);

verificar('defecto: desde hace 29 días', $dia(29, '00:00:00') === $defecto['desde'] . ' 00:00:00', true);
verificar('defecto: hasta hoy', $hoy->format('Y-m-d'), $defecto['hasta']);

$esperadoDefecto = [9401, 9402, 9406, 9407];
verificar('ventas: el defecto excluye las antiguas y respeta los bordes', $esperadoDefecto,
    $ordenados($ids($venta->getAll($defecto['desde'], $defecto['hasta']), 'idventa')));
verificar('compras: el defecto excluye las antiguas y respeta los bordes', $esperadoDefecto,
    $ordenados($ids($compra->getAll($defecto['desde'], $defecto['hasta']), 'idcompra')));

$explicito = RangoFechas::resolver(['desde' => $hoy->modify('-250 days')->format('Y-m-d'), 'hasta' => $hoy->modify('-30 days')->format('Y-m-d')]);
verificar('rango explícito', [9403, 9404, 9408], $ordenados($ids($venta->getAll($explicito['desde'], $explicito['hasta']), 'idventa')));
verificar('rango explícito (compras)', [9403, 9404, 9408], $ordenados($ids($compra->getAll($explicito['desde'], $explicito['hasta']), 'idcompra')));

$todo = RangoFechas::resolver(['todo' => '1']);
verificar('todo: sin límites', [null, null, true], [$todo['desde'], $todo['hasta'], $todo['todo']]);
verificar('ventas: todo devuelve todas, anuladas incluidas', array_keys($casos), $ordenados($ids($venta->getAll($todo['desde'], $todo['hasta']), 'idventa')));
verificar('compras: todo devuelve todas', array_keys($casos), $ordenados($ids($compra->getAll($todo['desde'], $todo['hasta']), 'idcompra')));
verificar('sin argumentos sigue devolviendo todo', array_keys($casos), $ordenados($ids($venta->getAll(), 'idventa')));

verificar('vendedor: usa el mismo rango (ventas)', [9401, 9402, 9406],
    $ordenados($ids($venta->getPorUsuario(9401, $defecto['desde'], $defecto['hasta']), 'idventa')));
verificar('vendedor: usa el mismo rango (compras)', [9401, 9402, 9406],
    $ordenados($ids($compra->getPorUsuario(9401, $defecto['desde'], $defecto['hasta']), 'idcompra')));
verificar('vendedor: sin rango ve todo lo suyo', [9401, 9402, 9403, 9404, 9405, 9406, 9408],
    $ordenados($ids($venta->getPorUsuario(9401), 'idventa')));

foreach ([
    'fecha con basura' => ['desde' => 'abc', 'hasta' => $hoy->format('Y-m-d')],
    'día inexistente' => ['desde' => '2026-02-31', 'hasta' => $hoy->format('Y-m-d')],
    'formato d/m/Y' => ['desde' => '01/01/2026', 'hasta' => '02/01/2026'],
    'desde mayor que hasta' => ['desde' => $hoy->format('Y-m-d'), 'hasta' => $hoy->modify('-3 days')->format('Y-m-d')],
    'solo desde' => ['desde' => $hoy->format('Y-m-d')],
    'arreglo en vez de texto' => ['desde' => ['x'], 'hasta' => ['y']],
    'todo vacío' => ['todo' => '', 'desde' => 'zzz'],
] as $nombre => $get) {
    $r = RangoFechas::resolver($get);
    verificar("inválido ($nombre) cae al defecto", [$defecto['desde'], $defecto['hasta'], true], [$r['desde'], $r['hasta'], $r['defecto']]);
}

// Limpieza: primero se listan las filas con la marca y los ids propios y se comprueba el conteo.
$ventasPropias = (int) $pdo->query("SELECT COUNT(*) FROM venta WHERE observacion = '" . MARCA . "' AND idventa BETWEEN 9401 AND 9499")->fetchColumn();
$comprasPropias = (int) $pdo->query("SELECT COUNT(*) FROM compra WHERE observaciones = '" . MARCA . "' AND idcompra BETWEEN 9401 AND 9499")->fetchColumn();
verificar('limpieza: filas propias a borrar', [count($casos), count($casos)], [$ventasPropias, $comprasPropias]);
$pdo->exec("DELETE FROM venta WHERE observacion = '" . MARCA . "' AND idventa BETWEEN 9401 AND 9499");
$pdo->exec("DELETE FROM compra WHERE observaciones = '" . MARCA . "' AND idcompra BETWEEN 9401 AND 9499");
$pdo->exec('DELETE FROM usuarios WHERE idusuario IN (9401, 9402)');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

terminarTests();
