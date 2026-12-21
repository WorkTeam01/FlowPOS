<?php

/**
 * El catálogo `permiso` no admite nombres repetidos (el código los busca por literal) y
 * rol.dashboard solo acepta los valores de Rol::DASHBOARDS, definidos en un único lugar.
 *
 *   php tests/PermisoDashboardTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Rol.php';

const MARCA_PERMISO = 'zz_test_permuniq_';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

$limpiar = function () use ($pdo) {
    $pdo->query("SELECT COUNT(*) FROM permiso WHERE nombre LIKE '" . MARCA_PERMISO . "%'")->fetchColumn();
    $pdo->exec("DELETE FROM permiso WHERE nombre LIKE '" . MARCA_PERMISO . "%'");
};
$limpiar();
register_shutdown_function($limpiar);

// A) permiso.nombre único
$repetidos = $pdo->query('SELECT COUNT(*) FROM (SELECT nombre FROM permiso GROUP BY nombre HAVING COUNT(*) > 1) d')->fetchColumn();
verificar('el catálogo del schema no tiene nombres de permiso repetidos', 0, (int) $repetidos);

$insertar = $pdo->prepare('INSERT INTO permiso (nombre) VALUES (?)');
$insertar->execute([MARCA_PERMISO . 'a']);
$codigo = null;
try {
    $insertar->execute([MARCA_PERMISO . 'a']);
} catch (PDOException $e) {
    $codigo = $e->getCode();
}
verificar('insertar un permiso con nombre duplicado falla con 23000', '23000', $codigo);
verificar('el duplicado no se guardó', 1, (int) $pdo->query("SELECT COUNT(*) FROM permiso WHERE nombre = '" . MARCA_PERMISO . "a'")->fetchColumn());

// B) rol.dashboard validado contra Rol::DASHBOARDS
$rol = new Rol();
$base = ['nombre' => MARCA_PERMISO . 'rol_inexistente', 'dashboard' => 'dashboard_general.php'];

$errores = $rol->validarDatos(['dashboard' => 'x.php'] + $base);
verificar('un dashboard fuera de la lista da error de validación', ['El dashboard seleccionado no es válido'], $errores);
verificar('un dashboard con ruta relativa da error', 1, count($rol->validarDatos(['dashboard' => '../index.php'] + $base)));
verificar('un dashboard vacío sigue siendo obligatorio', ['El dashboard del rol es obligatorio'], $rol->validarDatos(['dashboard' => ''] + $base));
foreach (array_keys(Rol::DASHBOARDS) as $dashboard) {
    verificar("dashboard válido $dashboard pasa la validación", [], $rol->validarDatos(['dashboard' => $dashboard] + $base));
}
verificar('las etiquetas de la vista cubren exactamente las mismas claves', array_keys(Rol::DASHBOARDS), array_keys(Rol::DASHBOARD_ETIQUETAS));
foreach (Rol::DASHBOARDS as $vista) {
    verificar("la vista $vista existe", true, is_file(__DIR__ . '/../' . $vista));
}

// index.php no debe volver a definir su propia whitelist.
$indice = file_get_contents(__DIR__ . '/../index.php');
verificar('index.php resuelve el dashboard con Rol::DASHBOARDS', true, str_contains($indice, 'Rol::DASHBOARDS['));
verificar('index.php no define una lista propia de dashboards', 0, preg_match('/[\'"]dashboard_(vendedor|supervisor|general)\.php[\'"]\s*=>/', $indice));

terminarTests();
