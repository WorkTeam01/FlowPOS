<?php

/**
 * Política de longitud mínima de clave (Usuario::CLAVE_MIN_LONGITUD): se aplica
 * al crear, al editar y al cambiar la clave del perfil, y no queda ningún
 * literal de longitud en el código que la valida.
 *
 *   php tests/ClavePoliticaTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../views/layouts/session.php';
require_once __DIR__ . '/../controllers/usuarios/UsuarioController.php';
require_once __DIR__ . '/../controllers/usuarios/PerfilController.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

vaciarTablas($pdo, ['sesionusuario', 'usuarios', 'rol']);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'rol', ['idrol' => 9401, 'nombre' => 'TEST admin', 'es_admin' => 1, 'estado' => 1]);
insertarFila($pdo, 'usuarios', [
    'idusuario' => 9401, 'nombre' => 'TEST9401', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI',
    'numdocumento' => 'TEST-9401', 'correo' => 'test-clave-9401@example.invalid', 'idrol' => 9401,
    'clave' => password_hash('actual-TEST', PASSWORD_DEFAULT), 'estado' => 1,
]);
$token = 'TEST-clave-politica';
insertarFila($pdo, 'sesionusuario', ['idusuario' => 9401, 'estado' => 1, 'token_hash' => hash('sha256', $token)]);

$_SESSION['usuario_id'] = 9401;
$_SESSION['autenticado'] = true;
$_SESSION[SesionTokenService::CLAVE_SESION] = $token;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_FILES = [];

// Longitudes fijas a propósito: si alguien baja la constante, estos casos deben fallar.
$min = 8;
$corta = str_repeat('a', 7);
$justa = str_repeat('a', 8);
$msg = "La contraseña debe tener al menos $min caracteres";
$filas = fn() => (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
$claveGuardada = fn() => $pdo->query('SELECT clave FROM usuarios WHERE idusuario = 9401')->fetchColumn();

verificar('el mínimo vigente es 8', 8, Usuario::CLAVE_MIN_LONGITUD);

// Alta: la confirmación distinta hace que una clave válida se detenga después de la validación, sin crear filas
$alta = function ($clave) {
    $_POST = [
        'idrol' => 9401, 'nombre' => 'TESTclave', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI',
        'numdocumento' => 'TEST-CLAVE-ALTA', 'correo' => 'test-clave-alta@example.invalid',
        'clave' => $clave, 'confirmar_clave' => $clave . 'x', 'estado' => 1,
    ];
    return (new UsuarioController())->guardar();
};
$antes = $filas();
$r = $alta($corta);
verificar('alta: clave de 7 se rechaza con el mensaje', $msg, $r['message']);
$r = $alta($justa);
verificar('alta: clave de 8 supera la validación de longitud', 'Las contraseñas no coinciden', $r['message']);
verificar('alta: no se crean filas', $antes, $filas());

// Modelo: validarDatos sirve a quien lo llame fuera del controlador
$base = ['nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-CLAVE-MODELO', 'correo' => 'test-clave-modelo@example.invalid', 'idrol' => 9401];
$modelo = new Usuario();
verificar('modelo: clave de 7 produce el error', true, in_array($msg, $modelo->validarDatos($base + ['clave' => $corta]), true));
verificar('modelo: clave de 8 no produce el error', false, in_array($msg, $modelo->validarDatos($base + ['clave' => $justa]), true));

// Edición: la clave de 7 se rechaza antes de tocar la BD; vacía significa no cambiar
$editar = function ($clave) {
    $_POST = [
        'idusuario' => 9401, 'idrol' => 9401, 'nombre' => 'TEST9401', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI',
        'numdocumento' => 'TEST-9401', 'correo' => 'test-clave-9401@example.invalid', 'estado' => 1,
        'clave' => $clave, 'confirmar_clave' => $clave,
    ];
    return (new UsuarioController())->actualizar();
};
$hashInicial = $claveGuardada();
$r = $editar($corta);
verificar('edición: clave de 7 se rechaza con el mensaje', $msg, $r['message']);
verificar('edición: la clave guardada no cambia', $hashInicial, $claveGuardada());
$r = $editar('');
verificar('edición: clave vacía no cambia la clave y procede', true, $r['success']);
verificar('edición: clave vacía conserva el hash', $hashInicial, $claveGuardada());
// Perfil (antes de editar con clave válida: cambiar la clave cierra las sesiones de la cuenta): con una clave actual incorrecta, la de 8 llega hasta esa comprobación sin escribir
$perfil = function ($nueva) {
    $_POST = ['clave_actual' => 'incorrecta-TEST', 'nueva_clave' => $nueva, 'confirmar_nueva_clave' => $nueva];
    return (new PerfilController())->cambiarClave();
};
$hashPerfil = $claveGuardada();
$r = $perfil($corta);
verificar('perfil: clave de 7 se rechaza con el mensaje', "La nueva contraseña debe tener al menos $min caracteres.", $r['message']);
$r = $perfil($justa);
verificar('perfil: clave de 8 supera la validación de longitud', 'La contraseña actual es incorrecta.', $r['message']);
verificar('perfil: la clave guardada no cambia', $hashPerfil, $claveGuardada());

$r = $editar($justa);
verificar('edición: clave de 8 procede', true, $r['success']);
verificar('edición: clave de 8 se guarda', true, password_verify($justa, $claveGuardada()));

// Login: el servidor no valida la longitud de claves ya guardadas
$login = file_get_contents(__DIR__ . '/../controllers/auth/AuthController.php');
verificar('login del servidor sin comprobación de longitud', 0, preg_match('/strlen\s*\(\s*\$clave\s*\)/', $login));

// Estático: la longitud mínima no se reescribe como literal
$archivos = [
    'controllers/usuarios/UsuarioController.php',
    'controllers/usuarios/PerfilController.php',
    'models/Usuario.php',
    'views/usuarios/create.php',
    'views/usuarios/update.php',
    'views/usuarios/perfil.php',
    'public/js/modules/usuarios/create-usuario.js',
    'public/js/modules/usuarios/update-usuario.js',
    'public/js/modules/usuarios/perfil-usuario.js',
];
foreach ($archivos as $rel) {
    $codigo = file_get_contents(__DIR__ . '/../' . $rel);
    $literal = preg_match('/(strlen\s*\(\s*\$\w+(\[[^\]]+\])?\s*\)|\.length)\s*<\s*\d+|minlength="\d+"|Mínimo \d+ caracteres|al menos \d+ caracteres/u', $codigo, $m) ? $m[0] : '';
    verificar("sin literal de longitud de clave en $rel", '', $literal);
}

vaciarTablas($pdo, ['sesionusuario', 'usuarios', 'rol']);
$resto = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE nombre LIKE 'TEST%' OR correo LIKE 'test-clave-%'")->fetchColumn();
verificar('sin filas de prueba al terminar', 0, $resto);

terminarTests();
