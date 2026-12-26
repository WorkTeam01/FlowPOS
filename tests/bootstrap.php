<?php

/**
 * Arranque común de los tests: apunta la app a `flowpos_test` (nunca a `flowpos`).
 * La BD la crea `php tests/run.php` desde database/schema.sql; aquí solo se comprueba que exista.
 */

const BD_TEST = 'flowpos_test';

// Una deprecación hace fallar el test (run.php detecta la línea FALLA); las silenciadas con @ se respetan.
set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    if (error_reporting() & $nivel) {
        fwrite(STDERR, "FALLA deprecación: $mensaje en $archivo:$linea\n");
    }

    return true;
}, E_DEPRECATED | E_USER_DEPRECATED);

require_once __DIR__ . '/../config/env.php';

if (env('DB_NAME') === BD_TEST) {
    fwrite(STDERR, "DB_NAME ya apunta a la BD de pruebas; el .env debe apuntar a la real.\n");
    exit(2);
}

$admin = new PDO('mysql:host=' . env('DB_HOST') . ';charset=utf8mb4', env('DB_USER'), env('DB_PASS'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$existe = $admin->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . BD_TEST . "'")
    ->fetchColumn();
unset($admin);
if (!$existe) {
    fwrite(STDERR, BD_TEST . " no existe: ejecuta `php tests/run.php` para crearla desde database/schema.sql.\n");
    exit(2);
}

// env() lee getenv() en cada llamada, así que el cambio llega a Conexion.
putenv('DB_NAME=' . BD_TEST);
require_once __DIR__ . '/../config/conexion.php';

$pdo = Conexion::getInstance()->getConnection();
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== BD_TEST) {
    fwrite(STDERR, "La conexión no apunta a " . BD_TEST . "; se aborta.\n");
    exit(2);
}

$GLOBALS['fallos_test'] = [];

function verificar($nombre, $esperado, $real)
{
    $ok = is_float($esperado) || is_float($real)
        ? abs($esperado - $real) < 0.0001
        : $esperado === $real;
    $fmt = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE);
    echo ($ok ? 'OK    ' : 'FALLA ') . $nombre . ($ok ? '' : ': esperado ' . $fmt($esperado) . ', real ' . $fmt($real)) . "\n";
    if (!$ok) {
        $GLOBALS['fallos_test'][] = $nombre;
    }
}

/** Inserta una fila ignorando las claves que no sean columnas de la tabla. */
function insertarFila(PDO $pdo, $tabla, array $fila)
{
    $cols = array_column($pdo->query("SHOW COLUMNS FROM `$tabla`")->fetchAll(), 'Field');
    $fila = array_intersect_key($fila, array_flip($cols));
    $lista = implode(',', array_map(fn($c) => "`$c`", array_keys($fila)));
    $marks = implode(',', array_fill(0, count($fila), '?'));
    $pdo->prepare("INSERT INTO `$tabla` ($lista) VALUES ($marks)")->execute(array_values($fila));
}

function vaciarTablas(PDO $pdo, array $tablas)
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tablas as $tabla) {
        $pdo->exec("DELETE FROM `$tabla`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

function terminarTests()
{
    exit($GLOBALS['fallos_test'] ? 1 : 0);
}
