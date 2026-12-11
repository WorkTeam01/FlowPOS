<?php

/**
 * Corre todas las verificaciones del proyecto con un solo comando:
 *   php tests/run.php
 *
 * Cada tests/*Test.php va en su propio proceso: terminan con exit() y comparten
 * singletons (Conexion, cachés estáticas) que no deben filtrarse entre ellos.
 * Sale con 1 si cualquier paso falla.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$raiz = dirname(__DIR__);
$php = escapeshellarg(PHP_BINARY);
$pasos = [];

foreach (glob(__DIR__ . '/*Test.php') as $archivo) {
    $pasos['tests/' . basename($archivo)] = "$php " . escapeshellarg($archivo);
}

$pasos['scripts/check-escape.php'] = "$php " . escapeshellarg($raiz . '/scripts/check-escape.php');

$phpstan = $raiz . '/tools/phpstan.phar';
if (is_file($phpstan)) {
    $pasos['phpstan'] = "$php " . escapeshellarg($phpstan) . ' analyse --memory-limit=512M --no-progress --error-format=raw';
} else {
    echo "AVISO tools/phpstan.phar no existe (está ignorado por git): se omite PHPStan\n";
}

$fallidos = [];
foreach ($pasos as $nombre => $comando) {
    echo "== $nombre\n";
    passthru($comando . ' 2>&1', $codigo);
    if ($codigo !== 0) {
        $fallidos[] = $nombre;
    }
}

echo "\n";
if ($fallidos) {
    echo 'FALLARON ' . count($fallidos) . ' de ' . count($pasos) . ': ' . implode(', ', $fallidos) . "\n";
    exit(1);
}
echo 'OK: ' . count($pasos) . " pasos\n";
exit(0);
