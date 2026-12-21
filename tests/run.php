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
chdir($raiz); // phpstan.neon resuelve sus rutas relativas al directorio actual
$php = escapeshellarg(PHP_BINARY);
$pasos = [];

recrearBdTest($raiz . '/database/schema.sql');

foreach (glob(__DIR__ . '/*Test.php') as $archivo) {
    $pasos['tests/' . basename($archivo)] = "$php " . escapeshellarg($archivo);
}

$pasos['scripts/check-escape.php'] = "$php " . escapeshellarg($raiz . '/scripts/check-escape.php');

$lint = $raiz . '/vendor/bin/parallel-lint';
if (is_file($lint)) {
    $pasos['lint'] = "$php " . escapeshellarg($lint) . ' ' . implode(' ', array_map(fn($d) => escapeshellarg($raiz . '/' . $d), ['config', 'controllers', 'models', 'services', 'views', 'tests', 'index.php'])) . ' --no-progress';
}

$phpstan = is_file($raiz . '/vendor/bin/phpstan') ? $raiz . '/vendor/bin/phpstan' : $raiz . '/tools/phpstan.phar';
if (is_file($phpstan)) {
    $pasos['phpstan'] = "$php " . escapeshellarg($phpstan) . ' analyse --memory-limit=512M --no-progress --error-format=raw';
} else {
    echo "AVISO sin vendor/bin/phpstan (composer install) ni tools/phpstan.phar: se omite PHPStan\n";
}

$fallidos = [];
foreach ($pasos as $nombre => $comando) {
    echo "== $nombre\n";
    exec($comando . ' 2>&1', $lineas, $codigo);
    echo implode("\n", $lineas) . ($lineas ? "\n" : '');

    $fallo = $codigo !== 0;
    // Un test que sale con 0 sin ejecutar nada (p. ej. sin .env) no cuenta como verde.
    if (!$fallo && str_starts_with($nombre, 'tests/')) {
        $conOk = false;
        foreach ($lineas as $linea) {
            if (preg_match('/^(FALLA|FAIL)/', $linea)) {
                $fallo = true;
            }
            if (str_starts_with($linea, 'OK')) {
                $conOk = true;
            }
        }
        $fallo = $fallo || !$conOk;
    }
    if ($fallo) {
        $fallidos[] = $nombre;
    }
    $lineas = [];
}

echo "\n";
if ($fallidos) {
    echo 'FALLARON ' . count($fallidos) . ' de ' . count($pasos) . ': ' . implode(', ', $fallidos) . "\n";
    exit(1);
}
echo 'OK: ' . count($pasos) . " pasos\n";
exit(0);

/**
 * Recrea `flowpos_test` desde schema.sql en cada corrida, para que un cambio de esquema
 * se refleje siempre y no dependa de que exista la BD real.
 */
function recrearBdTest($schema)
{
    $bd = 'flowpos_test';
    require_once __DIR__ . '/../config/env.php';

    // Salvaguarda: este DROP nunca debe poder apuntar a otra base.
    if ($bd !== 'flowpos_test' || env('DB_NAME') === $bd) {
        fwrite(STDERR, "Se aborta: el nombre de la BD a borrar debe ser exactamente flowpos_test y distinto del DB_NAME del .env.\n");
        exit(2);
    }

    $sql = file_get_contents($schema);
    if ($sql === false || trim($sql) === '') {
        fwrite(STDERR, "No se pudo leer $schema\n");
        exit(2);
    }

    try {
        $pdo = new PDO('mysql:host=' . env('DB_HOST') . ';charset=utf8mb4', env('DB_USER'), env('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("DROP DATABASE IF EXISTS `$bd`");
        $pdo->exec("CREATE DATABASE `$bd` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $pdo->exec("USE `$bd`");
        // exec() de varias sentencias no reporta el error de las posteriores a la primera:
        // se recorre cada resultado con nextRowset() para que un fallo aborte.
        $st = $pdo->query($sql);
        do {
        } while ($st->nextRowset());
    } catch (PDOException $e) {
        fwrite(STDERR, 'No se pudo crear ' . $bd . ' desde schema.sql: ' . $e->getMessage() . "\n");
        exit(2);
    }
    echo "== $bd recreada desde database/schema.sql\n";
}
