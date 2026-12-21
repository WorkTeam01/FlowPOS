<?php

/**
 * La conexión y las tablas son utf8mb4: un texto con emoji (4 bytes por carácter) se guarda y se lee
 * idéntico a través de un modelo real. Con la conexión en utf8 (3 bytes) el emoji se rechaza o se trunca.
 *
 *   php tests/CharsetTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Categoria.php';

const PREFIJO_CHARSET = 'TEST-CHARSET ';

function limpiarCharset(PDO $pdo)
{
    $filas = $pdo->query("SELECT idcategoria FROM categoria WHERE nombre LIKE '" . PREFIJO_CHARSET . "%'")->fetchAll(PDO::FETCH_COLUMN);
    if ($filas) {
        $pdo->exec('DELETE FROM categoria WHERE idcategoria IN (' . implode(',', array_map('intval', $filas)) . ')');
    }
    return count($filas);
}

/** @var PDO $pdo Lo define tests/bootstrap.php. */
limpiarCharset($pdo);

$conn = $pdo->query('SELECT @@character_set_client, @@character_set_connection, @@character_set_results')->fetch(PDO::FETCH_NUM);
verificar('la conexión usa utf8mb4 (client, connection, results)', ['utf8mb4', 'utf8mb4', 'utf8mb4'], $conn);

$bd = $pdo->query("SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()")->fetchColumn();
verificar('la BD de pruebas está en utf8mb4_general_ci', 'utf8mb4_general_ci', $bd);
verificar('categoria.nombre está en utf8mb4_general_ci', 'utf8mb4_general_ci', $pdo->query(
    "SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categoria' AND COLUMN_NAME = 'nombre'"
)->fetchColumn());

$nombre = PREFIJO_CHARSET . 'Café ñandú 😀';
$categoria = new Categoria();
verificar('crear una categoría con emoji', true, $categoria->crear(['nombre' => $nombre]));

$guardado = $pdo->prepare('SELECT nombre, HEX(nombre), idcategoria FROM categoria WHERE nombre = ?');
$guardado->execute([$nombre]);
$fila = $guardado->fetch(PDO::FETCH_NUM);
verificar('el nombre se relee idéntico', $nombre, $fila[0] ?? null);
verificar('el emoji ocupa 4 bytes en la tabla', 'F09F9880', substr($fila[1] ?? '', -8));

$id = (int) ($fila[2] ?? 0);
$porModelo = $categoria->getById($id);
verificar('getById devuelve el nombre idéntico', $nombre, $porModelo['nombre'] ?? null);

verificar('limpieza: filas del marcador borradas', 1, limpiarCharset($pdo));
verificar('limpieza: no quedan filas', 0, limpiarCharset($pdo));

terminarTests();
