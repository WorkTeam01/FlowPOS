<?php

/**
 * El recibo real (views/ventas/recibo.php) genera un PDF válido, con y sin logo
 * del negocio. Cada recibo se renderiza en un proceso aparte: la vista declara
 * funciones y emite el PDF, así que no puede incluirse dos veces.
 *
 *   php tests/ReciboPdfTest.php
 */

require_once __DIR__ . '/bootstrap.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */

if (($argv[1] ?? '') === 'render') {
    $_SERVER['HTTP_USER_AGENT'] = 'TEST';
    require_once __DIR__ . '/../views/layouts/session.php';
    require_once __DIR__ . '/../services/SesionTokenService.php';

    $_SESSION['autenticado'] = true;
    $_SESSION['usuario_id'] = 9001;
    $_SESSION['sesion_revocation_token'] = (new SesionTokenService())->registrar(9001, '127.0.0.1', 'TEST');
    $_GET['id'] = (int) $argv[2];

    require __DIR__ . '/../views/ventas/recibo.php';
    session_destroy();
    exit;
}

$tablas = ['sesionusuario', 'pagoventa', 'detalleventa', 'venta', 'producto', 'usuarios', 'rolpermiso', 'rol', 'sucursal', 'empresa'];
$dirLogos = __DIR__ . '/../public/uploads/empresas';
$logo = 'test_recibo_logo_' . getmypid() . '.png';

vaciarTablas($pdo, $tablas);
copy(__DIR__ . '/../public/img/icon-192.png', "$dirLogos/$logo");
register_shutdown_function(fn() => @unlink("$dirLogos/$logo"));

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
insertarFila($pdo, 'rol', ['idrol' => 9001, 'nombre' => 'TEST admin', 'es_admin' => 1, 'dashboard' => 'dashboard.php', 'estado' => 1]);
insertarFila($pdo, 'empresa', ['idempresa' => 9001, 'nombre' => 'TEST & <empresa>', 'nit' => 'TEST', 'direccion' => 'TEST', 'telefono' => 'TEST', 'email' => 'test@example.invalid', 'imagen' => '', 'estado' => 1]);
insertarFila($pdo, 'sucursal', ['idsucursal' => 9001, 'idempresa' => 9001, 'nombre' => 'TEST sucursal', 'estado' => 1]);
insertarFila($pdo, 'usuarios', ['idusuario' => 9001, 'nombre' => 'TEST', 'apellidopaterno' => 'TEST', 'tipodocumento' => 'CI', 'numdocumento' => 'TEST-9001', 'correo' => 'test-recibo-pdf@example.invalid', 'idrol' => 9001, 'clave' => 'x', 'estado' => 1, 'idsucursal' => 9001]);
insertarFila($pdo, 'producto', ['idproducto' => 9001, 'codigo' => 'TEST-9001', 'nombre' => 'TEST producto', 'stock' => 5, 'stockminimo' => 1, 'stockmaximo' => 10, 'preciocompra' => 5, 'precioventa' => 10, 'estado' => 1]);
insertarFila($pdo, 'venta', ['idventa' => 9001, 'idusuario' => 9001, 'estado' => 1, 'totalventa' => 18, 'observacion' => 'TEST observación']);
insertarFila($pdo, 'detalleventa', ['idventa' => 9001, 'idproducto' => 9001, 'cantidad' => 2, 'precioventa' => 10, 'descuento' => 1]);
insertarFila($pdo, 'pagoventa', ['idventa' => 9001, 'metodopago' => 'efectivo', 'monto' => 10, 'pagorecibido' => 20, 'cambio' => 10]);
insertarFila($pdo, 'pagoventa', ['idventa' => 9001, 'metodopago' => 'qr', 'monto' => 8, 'pagorecibido' => 8, 'cambio' => 0]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

function renderizarRecibo(int $idventa): string
{
    $proceso = proc_open([PHP_BINARY, __FILE__, 'render', (string) $idventa], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubos);
    $salida = stream_get_contents($tubos[1]);
    fwrite(STDERR, stream_get_contents($tubos[2]));
    proc_close($proceso);

    return $salida;
}

function contarImagenes(string $pdf): int
{
    return preg_match_all('#/Subtype\s*/Image#', $pdf);
}

$sinLogo = renderizarRecibo(9001);
$pdo->prepare('UPDATE empresa SET imagen = ? WHERE idempresa = 9001')->execute([$logo]);
$conLogo = renderizarRecibo(9001);

foreach (['sin logo' => $sinLogo, 'con logo' => $conLogo] as $caso => $pdf) {
    verificar("$caso: la salida es un PDF", '%PDF-', substr($pdf, 0, 5));
    verificar("$caso: el PDF está completo", true, str_ends_with(rtrim($pdf), '%%EOF'));
    verificar("$caso: incluye la marca al pie", true, contarImagenes($pdf) > 0);
}
verificar('el logo del negocio agrega una imagen', true, contarImagenes($conLogo) > contarImagenes($sinLogo));

vaciarTablas($pdo, $tablas);
terminarTests();
