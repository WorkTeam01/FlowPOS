<?php

/**
 * Coste de bcrypt fijo (12) en todas las versiones de PHP: el hash descartable
 * del login, el alta y el cambio de clave cuestan lo mismo, y un hash antiguo se
 * actualiza al iniciar sesión. El login termina con exit(), así que corre en un
 * proceso aparte.
 *
 *   php tests/ClaveCostoTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../views/layouts/session.php';
require_once __DIR__ . '/../controllers/auth/AuthController.php';
require_once __DIR__ . '/../models/Usuario.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

if (($argv[1] ?? '') === 'login') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_USER_AGENT'] = 'TEST';
    $_POST = ['csrf_token' => generateCSRFToken(), 'identifier' => $argv[2], 'clave' => str_replace('{NUL}', "\0", $argv[3])]; // argv no admite bytes nulos
    register_shutdown_function(fn() => session_destroy());
    (new AuthController())->login();
    exit;
}

$tablas = ['intento_login', 'sesionusuario', 'usuarios', 'rol'];
vaciarTablas($pdo, $tablas);

$correo = 'test-costo@example.invalid';
$clave = 'clave-TEST-9501';
$antiguo = password_hash($clave, PASSWORD_BCRYPT, ['cost' => 10]);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'rol', ['idrol' => 9501, 'nombre' => 'TEST rol', 'es_admin' => 0, 'dashboard' => 'dashboard.php', 'estado' => 1]);
insertarFila($pdo, 'usuarios', ['idusuario' => 9501, 'nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-9501', 'correo' => $correo, 'idrol' => 9501, 'clave' => $antiguo, 'estado' => 1]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$coste = fn(string $hash) => password_get_info($hash)['options']['cost'] ?? 0;
$guardada = fn(int $id) => $pdo->query("SELECT clave FROM usuarios WHERE idusuario = $id")->fetchColumn();
$login = function (string $intento, ?string $quien = null) use ($correo) {
    $proceso = proc_open([PHP_BINARY, __FILE__, 'login', $quien ?? $correo, $intento], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubos);
    stream_get_contents($tubos[1]);
    fwrite(STDERR, stream_get_contents($tubos[2]));
    proc_close($proceso);
};

$descartable = (new ReflectionClass(AuthController::class))->getConstant('HASH_DESCARTABLE') ?: '';
verificar('hash descartable del login: coste 12', 12, $coste($descartable));

$login('incorrecta-TEST');
verificar('clave incorrecta: no toca el hash', $antiguo, $guardada(9501));

// Un fallo contra un hash antiguo debe tardar como el de un usuario inexistente (coste 10 es 4 veces más rápido)
$medir = function (?string $quien = null) use ($login, $pdo) {
    $tiempos = [];
    for ($i = 0; $i < 3; $i++) {
        $pdo->exec('DELETE FROM intento_login');
        $inicio = hrtime(true);
        $login('incorrecta-TEST', $quien);
        $tiempos[] = hrtime(true) - $inicio;
    }
    sort($tiempos);

    return $tiempos[1];
};
$inexistente = $medir('test-costo-nadie@example.invalid');
verificar('hash antiguo, cuenta activa: falla en el mismo tiempo que un inexistente', true, $medir() > $inexistente * 0.7);
$pdo->exec('UPDATE usuarios SET estado = 0 WHERE idusuario = 9501');
verificar('hash antiguo, cuenta desactivada: falla en el mismo tiempo que un inexistente', true, $medir() > $inexistente * 0.7);
$pdo->exec('UPDATE usuarios SET estado = 1 WHERE idusuario = 9501');
$pdo->exec('DELETE FROM intento_login');

// Un byte nulo no puede saltarse el registro del fallo ni entrar con la clave truncada
$fallos = fn() => (int) $pdo->query('SELECT COUNT(*) FROM intento_login WHERE exito = 0')->fetchColumn();
$login('incorrecta{NUL}TEST');
verificar('clave con byte nulo: el fallo queda registrado', 1, $fallos());
$login($clave . '{NUL}TEST');
verificar('clave correcta seguida de byte nulo: cuenta como fallo', 2, $fallos());
verificar('clave correcta seguida de byte nulo: no abre sesión', 0, (int) $pdo->query('SELECT COUNT(*) FROM sesionusuario WHERE idusuario = 9501')->fetchColumn());
$pdo->exec('DELETE FROM intento_login');

$login($clave);
verificar('login correcto: el hash pasa a coste 12', 12, $coste($guardada(9501)));
verificar('login correcto: la clave sigue sirviendo', true, password_verify($clave, $guardada(9501)));
verificar('login correcto: la sesión queda activa', 1, (int) $pdo->query('SELECT COUNT(*) FROM sesionusuario WHERE idusuario = 9501 AND estado = 1')->fetchColumn());

$actualizado = $guardada(9501);
$login($clave);
verificar('hash vigente: no se vuelve a calcular', $actualizado, $guardada(9501));

$modelo = new Usuario();
$modelo->actualizarClave(9501, 'otra-clave-TEST');
verificar('cambio de clave: coste 12', 12, $coste($guardada(9501)));

$modelo->crear(['nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'apellidomaterno' => '', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-9502', 'direccion' => '', 'telefono' => '', 'correo' => 'test-costo-alta@example.invalid', 'idrol' => 9501, 'clave' => $clave, 'imagen' => 'user_default.jpg', 'idsucursal' => null, 'estado' => 1]);
$alta = $pdo->query("SELECT clave FROM usuarios WHERE numdocumento = 'TEST-9502'")->fetchColumn();
verificar('alta: coste 12', 12, $coste((string) $alta));

vaciarTablas($pdo, $tablas);
terminarTests();
