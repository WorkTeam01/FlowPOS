<?php

/**
 * Caracterización de AuthorizationService: bypass del administrador, permisos por
 * rol (rolpermiso), permisos inexistentes o inactivos, cuentas inactivas y la
 * restricción de anular ventas por rol.
 *
 * Las cachés estáticas del servicio viven todo el proceso: cada escenario usa un
 * usuario y un rol propios para que una respuesta memorizada no tape otra.
 *
 *   php tests/AutorizacionTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../services/AuthorizationService.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

vaciarTablas($pdo, ['rolpermiso', 'permiso', 'usuarios', 'rol']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

insertarFila($pdo, 'rol', ['idrol' => 9101, 'nombre' => 'TEST admin', 'es_admin' => 1, 'estado' => 1]);
insertarFila($pdo, 'rol', ['idrol' => 9102, 'nombre' => 'TEST con ventas', 'es_admin' => 0, 'estado' => 1]);
insertarFila($pdo, 'rol', ['idrol' => 9103, 'nombre' => 'TEST sin permisos', 'es_admin' => 0, 'estado' => 1]);

insertarFila($pdo, 'permiso', ['idpermiso' => 9101, 'nombre' => 'ventas', 'estado' => 1]);
insertarFila($pdo, 'permiso', ['idpermiso' => 9102, 'nombre' => 'TEST-inactivo', 'estado' => 0]);
insertarFila($pdo, 'permiso', ['idpermiso' => 9103, 'nombre' => 'admin_completo', 'estado' => 1]);

insertarFila($pdo, 'rolpermiso', ['idrolpermiso' => 9101, 'idrol' => 9102, 'idpermiso' => 9101]);
insertarFila($pdo, 'rolpermiso', ['idrolpermiso' => 9102, 'idrol' => 9102, 'idpermiso' => 9102]);
insertarFila($pdo, 'rolpermiso', ['idrolpermiso' => 9103, 'idrol' => 9102, 'idpermiso' => 9103]);

$usuario = function ($id, $idrol, $estado) use ($pdo) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id,
        'nombre' => 'TEST',
        'apellidopaterno' => 'TEST',
        'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id",
        'correo' => "test-auth-$id@example.invalid",
        'idrol' => $idrol,
        'clave' => 'x',
        'estado' => $estado,
    ]);
};
$usuario(9101, 9101, 1); // administrador activo
$usuario(9102, 9102, 1); // rol con ventas
$usuario(9103, 9103, 1); // rol sin permisos
$usuario(9104, 9102, 0); // rol con ventas pero cuenta inactiva
$usuario(9105, 9101, 0); // administrador con cuenta inactiva
$usuario(9106, 9102, 1); // rol con ventas, para el permiso inexistente
$usuario(9107, 9102, 1); // rol con ventas, para el permiso inactivo
$usuario(9108, 9102, 1); // rol con ventas, para admin_completo

$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$auth = new AuthorizationService();

verificar('administrador: es administrador', true, $auth->esAdministrador(9101));
verificar('administrador: pasa cualquier permiso', true, $auth->tienePermisoNombre(9101, 'ventas'));
verificar('administrador: pasa un permiso inexistente', true, $auth->tienePermisoNombre(9101, 'TEST-no-existe'));
verificar('administrador inactivo: no es administrador', false, $auth->esAdministrador(9105));
verificar('administrador inactivo: no pasa permisos', false, $auth->tienePermisoNombre(9105, 'ventas'));

verificar('rol con ventas: tiene ventas', true, $auth->tienePermisoNombre(9102, 'ventas'));
verificar('rol con ventas: no es administrador', false, $auth->esAdministrador(9102));
verificar('rol sin permisos: no tiene ventas', false, $auth->tienePermisoNombre(9103, 'ventas'));
verificar('cuenta inactiva: no tiene ventas', false, $auth->tienePermisoNombre(9104, 'ventas'));
verificar('permiso inexistente: se niega', false, $auth->tienePermisoNombre(9106, 'TEST-no-existe'));
verificar('permiso inactivo asignado al rol: se niega', false, $auth->tienePermisoNombre(9107, 'TEST-inactivo'));
verificar('admin_completo asignado a un rol no admin: se niega', false, $auth->tienePermisoNombre(9108, 'admin_completo'));

verificar('anular: vendedor no puede', false, AuthorizationService::rolPuedeAnularVentas('vendedor', false));
verificar('anular: Vendedor (mayúscula) no puede', false, AuthorizationService::rolPuedeAnularVentas('Vendedor', false));
verificar('anular: supervisor puede', true, AuthorizationService::rolPuedeAnularVentas('supervisor', false));
verificar('anular: administrador puede', true, AuthorizationService::rolPuedeAnularVentas('administrador', true));
verificar('anular: administrador con rol llamado vendedor puede', true, AuthorizationService::rolPuedeAnularVentas('vendedor', true));

vaciarTablas($pdo, ['rolpermiso', 'permiso', 'usuarios', 'rol']);

terminarTests();
