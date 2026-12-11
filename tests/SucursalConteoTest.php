<?php

/**
 * Sucursal::contarUsuarios cuenta solo los usuarios activos de esa sucursal.
 *
 *   php tests/SucursalConteoTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Sucursal.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */
vaciarTablas($pdo, ['usuarios', 'sucursal', 'empresa']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'empresa', ['idempresa' => 9001, 'nombre' => 'TEST empresa', 'nit' => 'TEST', 'direccion' => 'TEST', 'telefono' => 'TEST', 'email' => 'test@example.invalid', 'imagen' => '', 'estado' => 1]);
foreach ([9001, 9002] as $id) {
    insertarFila($pdo, 'sucursal', ['idsucursal' => $id, 'idempresa' => 9001, 'nombre' => "TEST $id", 'estado' => 1]);
}
// Sucursal 9001: dos activos y un inactivo; 9002: ninguno.
foreach ([[7, 9001, 1], [8, 9001, 1], [9, 9001, 0]] as [$id, $suc, $estado]) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id,
        'nombre' => 'TEST',
        'apellidopaterno' => 'TEST',
        'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id",
        'correo' => "test-suc$id@example.invalid",
        'idrol' => 1,
        'clave' => 'x',
        'estado' => $estado,
        'idsucursal' => $suc,
    ]);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$modelo = new Sucursal();
verificar('sucursal con usuarios', 2, $modelo->contarUsuarios(9001));
verificar('sucursal sin usuarios', 0, $modelo->contarUsuarios(9002));

vaciarTablas($pdo, ['usuarios', 'sucursal', 'empresa']);
terminarTests();
