<?php

/**
 * Guards de UsuarioController::actualizar() y cambiarEstadoUsuario(): un no
 * administrador no toca cuentas administradoras, el sistema no se queda sin
 * administradores activos (tampoco desde el formulario de edición), desactivar
 * cierra las sesiones de la cuenta y editar un usuario conserva su sucursal.
 *
 *   php tests/UsuarioGuardsTest.php
 */

require_once __DIR__ . '/bootstrap.php';
// session.php define mensajeErrorSeguro() y arranca la sesión; debe cargarse antes de cualquier salida.
require_once __DIR__ . '/../views/layouts/session.php';
require_once __DIR__ . '/../controllers/usuarios/UsuarioController.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

vaciarTablas($pdo, ['sesionusuario', 'usuarios', 'rol']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'rol', ['idrol' => 9201, 'nombre' => 'TEST admin', 'es_admin' => 1, 'estado' => 1]);
insertarFila($pdo, 'rol', ['idrol' => 9202, 'nombre' => 'TEST vendedor', 'es_admin' => 0, 'estado' => 1]);

$usuario = function ($id, $idrol, $estado = 1, $idsucursal = null) use ($pdo) {
    insertarFila($pdo, 'usuarios', [
        'idusuario' => $id,
        'nombre' => "TEST$id",
        'apellidopaterno' => 'TEST',
        'tipodocumento' => 'CI',
        'numdocumento' => "TEST-$id",
        'correo' => "test-guards-$id@example.invalid",
        'idrol' => $idrol,
        'clave' => 'x',
        'estado' => $estado,
        'idsucursal' => $idsucursal,
    ]);
};
$sesion = function ($idusuario) use ($pdo) {
    static $n = 0;
    insertarFila($pdo, 'sesionusuario', ['idusuario' => $idusuario, 'estado' => 1, 'token_hash' => hash('sha256', 'TEST-sesion-' . ++$n)]);
};

$usuario(9201, 9201);      // único administrador activo (quien opera)
$usuario(9202, 9202);      // vendedor sin privilegios de administración
$usuario(9204, 9202, 1, 5); // vendedor con sucursal asignada (la fila de sucursal no existe: FK desactivadas)

$campo = fn($id, $col) => $pdo->query("SELECT `$col` FROM usuarios WHERE idusuario = $id")->fetchColumn();
$sesionesAbiertas = fn($id) => (int) $pdo->query("SELECT COUNT(*) FROM sesionusuario WHERE idusuario = $id AND estado = 1")->fetchColumn();

/** Llama a actualizar() como $operador enviando el formulario de edición de $id. */
$editar = function ($operador, $id, array $cambios = []) use ($pdo) {
    $fila = $pdo->query("SELECT * FROM usuarios WHERE idusuario = $id")->fetch();
    $_SESSION['usuario_id'] = $operador;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_FILES = [];
    $_POST = array_merge([
        'idusuario' => $id,
        'idrol' => $fila['idrol'],
        'nombre' => $fila['nombre'],
        'apellidopaterno' => $fila['apellidopaterno'],
        'tipodocumento' => $fila['tipodocumento'],
        'numdocumento' => $fila['numdocumento'],
        'correo' => $fila['correo'],
        'estado' => $fila['estado'],
    ], $cambios);
    return (new UsuarioController())->actualizar();
};

// Un no administrador no puede tocar una cuenta administradora
$r = $editar(9202, 9201, ['nombre' => 'TEST-modificado']);
verificar('no admin edita a un admin: se rechaza', false, $r['success']);
verificar('no admin edita a un admin: el nombre no cambia', 'TEST9201', $campo(9201, 'nombre'));

$_SESSION['usuario_id'] = 9202;
$r = (new UsuarioController())->cambiarEstadoUsuario(9201, 1);
verificar('no admin desactiva a un admin: se rechaza', false, $r['success']);
verificar('no admin desactiva a un admin: sigue activo', '1', (string) $campo(9201, 'estado'));

// El último administrador activo no se puede degradar ni desactivar
$r = $editar(9201, 9201, ['idrol' => 9202]);
verificar('último admin: no se le quita el rol', false, $r['success']);
verificar('último admin: conserva el rol', '9201', (string) $campo(9201, 'idrol'));

$_SESSION['usuario_id'] = 9201;
$r = (new UsuarioController())->cambiarEstadoUsuario(9201, 1);
verificar('último admin: no se desactiva con el botón de estado', false, $r['success']);

$r = $editar(9201, 9201, ['estado' => 0]);
verificar('último admin: no se desactiva desde la edición', false, $r['success']);
verificar('último admin: sigue activo tras editar con estado=0', '1', (string) $campo(9201, 'estado'));

// Con otro administrador activo, desactivar desde la edición sí procede y cierra sus sesiones
$usuario(9203, 9201);
$sesion(9203);
$sesion(9203);
$r = $editar(9201, 9203, ['estado' => 0]);
verificar('dos admins: se desactiva uno desde la edición', true, $r['success']);
verificar('dos admins: queda inactivo', '0', (string) $campo(9203, 'estado'));
verificar('desactivar desde la edición cierra sus sesiones', 0, $sesionesAbiertas(9203));
verificar(
    'las sesiones cerradas llevan el motivo admin_user',
    2,
    (int) $pdo->query("SELECT COUNT(*) FROM sesionusuario WHERE idusuario = 9203 AND motivo_cierre = 'admin_user'")->fetchColumn()
);

// Degradar una cuenta administradora enviando un rol no admin: el nuevo rol no es admin, así que solo el rol ACTUAL la protege
$r = $editar(9202, 9203, ['idrol' => 9202]);
verificar('no admin degrada a un admin con un rol no admin: se rechaza', false, $r['success']);
verificar('no admin degrada a un admin: conserva el rol', '9201', (string) $campo(9203, 'idrol'));

// Editar un usuario no debe borrarle la sucursal
$r = $editar(9201, 9204, ['nombre' => 'TEST-renombrado']);
verificar('editar un vendedor procede', true, $r['success']);
verificar('editar un vendedor conserva su sucursal', '5', (string) $campo(9204, 'idsucursal'));

vaciarTablas($pdo, ['sesionusuario', 'usuarios', 'rol']);

terminarTests();
