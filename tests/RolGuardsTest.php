<?php

/**
 * Guards de RolController: el sistema no se queda sin rol administrador activo,
 * un rol con usuarios no se desactiva ni se elimina, un rol de sistema no se
 * elimina y nadie edita los permisos de su propio rol.
 *
 *   php tests/RolGuardsTest.php
 */

require_once __DIR__ . '/bootstrap.php';
// session.php define mensajeErrorSeguro() y arranca la sesión; debe cargarse antes de cualquier salida.
require_once __DIR__ . '/../views/layouts/session.php';
require_once __DIR__ . '/../controllers/rol/RolController.php';

const MARCA_ROL = 'zz_test_rol_';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

// Los roles administradores del seed quedan activos en flowpos_test: para probar "el último"
// se desactivan mientras dura el test y se restauran al terminar (incluso si algo falla).
$estadoAdminsSeed = $pdo->query("SELECT idrol, estado FROM rol WHERE es_admin = 1 AND nombre NOT LIKE '" . MARCA_ROL . "%'")->fetchAll(PDO::FETCH_KEY_PAIR);

$limpiar = function () use ($pdo, $estadoAdminsSeed) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $filtroUsuarios = "WHERE idusuario BETWEEN 9301 AND 9399 AND correo LIKE 'zz-test-rol-%@example.invalid'";
    $filtroRoles = "WHERE nombre LIKE '" . MARCA_ROL . "%'";
    $pdo->query("SELECT COUNT(*) FROM usuarios $filtroUsuarios")->fetchColumn();
    $pdo->exec("DELETE FROM usuarios $filtroUsuarios");
    $pdo->query("SELECT COUNT(*) FROM rol $filtroRoles")->fetchColumn();
    $pdo->exec("DELETE FROM rolpermiso WHERE idrol IN (SELECT idrol FROM rol $filtroRoles)");
    $pdo->exec("DELETE FROM rol $filtroRoles");
    $pdo->query("SELECT COUNT(*) FROM permiso WHERE nombre LIKE '" . MARCA_ROL . "%'")->fetchColumn();
    $pdo->exec("DELETE FROM permiso WHERE nombre LIKE '" . MARCA_ROL . "%'");
    foreach ($estadoAdminsSeed as $idrol => $estado) {
        $pdo->prepare('UPDATE rol SET estado = ? WHERE idrol = ?')->execute([$estado, $idrol]);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
};
$limpiar();
register_shutdown_function($limpiar);

$pdo->exec('UPDATE rol SET estado = 0 WHERE es_admin = 1');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

$rol = function ($id, $sufijo, $esAdmin = 0, $esSistema = 0) use ($pdo) {
    insertarFila($pdo, 'rol', [
        'idrol' => $id,
        'nombre' => MARCA_ROL . $sufijo,
        'es_admin' => $esAdmin,
        'es_sistema' => $esSistema,
        'estado' => 1,
    ]);
};
$usuario = function ($id, $idrol) use ($pdo) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id,
        'nombre' => "TEST$id",
        'apellidopaterno' => 'TEST',
        'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id",
        'correo' => "zz-test-rol-$id@example.invalid",
        'idrol' => $idrol,
        'clave' => 'x',
        'estado' => 1,
    ]);
};
$estadoRol = fn($id) => $pdo->query("SELECT estado FROM rol WHERE idrol = $id")->fetchColumn();
$existeRol = fn($id) => (int) $pdo->query("SELECT COUNT(*) FROM rol WHERE idrol = $id")->fetchColumn();

$rol(9301, 'admin', 1);          // único administrador activo
$rol(9302, 'con_usuarios');      // no admin, con un usuario activo
$rol(9303, 'sistema', 0, 1);     // rol de sistema sin usuarios
$rol(9304, 'libre');             // rol sin usuarios, eliminable
$rol(9305, 'propio');            // rol del usuario que opera
$rol(9306, 'ajeno');             // rol cuyos permisos sí se pueden editar
$usuario(9301, 9302);
$usuario(9302, 9305);

$_SERVER['REQUEST_METHOD'] = 'POST';
$cambiarEstado = function ($id, $estadoActual) {
    $_POST = ['id' => $id, 'estado_actual' => $estadoActual];
    return (new RolController())->cambiarEstadoAjax();
};
$eliminar = function ($id) {
    $_POST = ['id' => $id];
    return (new RolController())->eliminarAjax();
};

// Último administrador activo
$r = $cambiarEstado(9301, 1);
verificar('último rol admin: no se desactiva', false, $r['success']);
verificar('último rol admin: el mensaje es el del guard', 'No se puede desactivar el último rol administrador activo', $r['message']);
verificar('último rol admin: sigue activo', '1', (string) $estadoRol(9301));

// Con otro administrador activo sí procede (el guard no bloquea de más)
$rol(9307, 'admin_2', 1);
$r = $cambiarEstado(9301, 1);
verificar('dos roles admin: se desactiva uno', true, $r['success']);
verificar('dos roles admin: queda inactivo', '0', (string) $estadoRol(9301));
$r = $cambiarEstado(9301, 0);
verificar('un rol inactivo se reactiva', true, $r['success']);

// Rol con usuarios asignados
$r = $cambiarEstado(9302, 1);
verificar('rol con usuarios: no se desactiva', false, $r['success']);
verificar('rol con usuarios: el mensaje es el del guard', 'No se puede desactivar el rol porque tiene usuarios asignados', $r['message']);
verificar('rol con usuarios: sigue activo', '1', (string) $estadoRol(9302));

// Eliminación
$r = $eliminar(9303);
verificar('rol de sistema: no se elimina', false, $r['success']);
verificar('rol de sistema: el mensaje es el del guard', 'No se puede eliminar un rol de sistema', $r['message']);
verificar('rol de sistema: sigue existiendo', 1, $existeRol(9303));

$r = $eliminar(9302);
verificar('rol con usuarios: no se elimina', false, $r['success']);
verificar('rol con usuarios: el mensaje de eliminar lo indica', 'No se puede eliminar el rol porque tiene 1 usuario(s) asignado(s)', $r['message']);
verificar('rol con usuarios: sigue existiendo', 1, $existeRol(9302));

$r = $eliminar(9304);
verificar('rol libre: se elimina', true, $r['success']);
verificar('rol libre: ya no existe', 0, $existeRol(9304));

// Nadie edita los permisos de su propio rol
// El catálogo puede estar vacío según el test previo: el guard filtra contra él, así que se añade un permiso propio.
$permiso = 9301;
insertarFila($pdo, 'permiso', ['idpermiso' => $permiso, 'nombre' => MARCA_ROL . 'permiso', 'estado' => 1]);
$permisosDe = fn($id) => (int) $pdo->query("SELECT COUNT(*) FROM rolpermiso WHERE idrol = $id")->fetchColumn();
$guardarPermisos = function ($operador, $idrol) use ($permiso) {
    $_POST = ['idrol' => $idrol, 'idpermiso' => [$permiso]];
    return (new RolController())->guardarPermisosAjax($operador);
};

$r = $guardarPermisos(9302, 9305);
verificar('propio rol: no se editan sus permisos', false, $r['success']);
verificar('propio rol: el mensaje es el del guard', 'No puede editar los permisos de su propio rol', $r['message']);
verificar('propio rol: no se asignó ningún permiso', 0, $permisosDe(9305));

$r = $guardarPermisos(9302, 9306);
verificar('rol ajeno: se editan sus permisos', true, $r['success']);
verificar('rol ajeno: queda con el permiso asignado', 1, $permisosDe(9306));

$limpiar();
$restantes = (int) $pdo->query("SELECT COUNT(*) FROM rol WHERE nombre LIKE '" . MARCA_ROL . "%'")->fetchColumn()
    + (int) $pdo->query("SELECT COUNT(*) FROM permiso WHERE nombre LIKE '" . MARCA_ROL . "%'")->fetchColumn()
    + (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE correo LIKE 'zz-test-rol-%@example.invalid'")->fetchColumn();
verificar('la limpieza no deja filas con el marcador', 0, $restantes);

terminarTests();
