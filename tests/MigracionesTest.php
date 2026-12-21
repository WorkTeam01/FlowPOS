<?php

/**
 * Las migraciones de database/migrations/*.sql (sin legacy/) deben ser idempotentes y dejar el
 * mismo esquema que database/schema.sql. Usa su propia BD temporal, nunca `flowpos` ni `flowpos_test`.
 *   php tests/MigracionesTest.php
 */

require_once __DIR__ . '/bootstrap.php';

const BD_MIG = 'flowpos_migtest';

if (BD_MIG !== 'flowpos_migtest' || getenv('DB_NAME') === BD_MIG || env('DB_NAME') === BD_MIG) {
    fwrite(STDERR, "Se aborta: el nombre de la BD temporal debe ser exactamente flowpos_migtest y distinto del DB_NAME del .env.\n");
    exit(2);
}

$raiz = dirname(__DIR__);
$admin = new PDO('mysql:host=' . env('DB_HOST') . ';charset=utf8mb4', env('DB_USER'), env('DB_PASS'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

function soltarBdMig(PDO $admin)
{
    $existe = $admin->query("SHOW DATABASES LIKE '" . BD_MIG . "'")->fetchAll(PDO::FETCH_COLUMN);
    echo '== SHOW DATABASES LIKE ' . BD_MIG . ': ' . json_encode($existe) . "\n";
    if ($existe === [BD_MIG]) {
        $admin->exec('DROP DATABASE `' . BD_MIG . '`');
    }
}

/** Ejecuta un script con varias sentencias recorriendo cada resultado: un fallo posterior a la primera sentencia también lanza. */
function ejecutarScript(PDO $pdo, $sql)
{
    $st = $pdo->query($sql);
    do {
    } while ($st->nextRowset());
}

/** Columnas e índices de todas las tablas, normalizados para comparar sin depender del orden de los índices. */
function esquema(PDO $pdo)
{
    $cols = $pdo->query("SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetchAll(PDO::FETCH_NUM);
    $idx = $pdo->query("SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
        FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX")->fetchAll(PDO::FETCH_NUM);
    $fk = $pdo->query("SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
        ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION")->fetchAll(PDO::FETCH_NUM);
    return ['columnas' => $cols, 'indices' => $idx, 'fk' => $fk];
}

function diferencias(array $a, array $b)
{
    $out = [];
    foreach (['columnas', 'indices', 'fk'] as $k) {
        $sa = array_map('json_encode', $a[$k]);
        $sb = array_map('json_encode', $b[$k]);
        foreach (array_diff($sa, $sb) as $d) {
            $out[] = "$k solo en schema: $d";
        }
        foreach (array_diff($sb, $sa) as $d) {
            $out[] = "$k solo tras migrar: $d";
        }
    }
    return $out;
}

/** Tablas y columnas de texto cuya collation no es la indicada (vacío = todo coincide). */
function coleccionesDistintas(PDO $pdo, $collation)
{
    // MariaDB 10.6+ informa el antiguo utf8 como utf8mb3 en information_schema.
    $validas = $collation === 'utf8_general_ci' ? ['utf8_general_ci', 'utf8mb3_general_ci'] : [$collation];
    $marcas = implode(', ', array_fill(0, count($validas), '?'));
    $t = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_COLLATION NOT IN ($marcas)");
    $t->execute($validas);
    $c = $pdo->prepare("SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLLATION_NAME IS NOT NULL AND COLLATION_NAME NOT IN ($marcas)");
    $c->execute($validas);
    return array_merge($t->fetchAll(PDO::FETCH_COLUMN), $c->fetchAll(PDO::FETCH_COLUMN));
}

/** HEX de cada columna de texto de cada fila: compara los bytes guardados, no su interpretación. */
function volcadoHex(PDO $pdo)
{
    $out = [];
    $cols = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLLATION_NAME IS NOT NULL ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetchAll(PDO::FETCH_NUM);
    $porTabla = [];
    foreach ($cols as [$t, $c]) {
        $porTabla[$t][] = $c;
    }
    foreach ($porTabla as $tabla => $columnas) {
        $sel = implode(', ', array_map(fn($c) => "HEX(`$c`)", $columnas));
        $out[$tabla] = $pdo->query("SELECT $sel FROM `$tabla` ORDER BY 1")->fetchAll(PDO::FETCH_NUM);
    }
    return $out;
}

function aplicarMigraciones(PDO $pdo, array $archivos)
{
    $errores = [];
    foreach ($archivos as $archivo) {
        try {
            ejecutarScript($pdo, file_get_contents($archivo));
        } catch (PDOException $e) {
            $errores[] = basename($archivo) . ': ' . $e->getMessage();
        }
    }
    return $errores;
}

function existeIndice(PDO $pdo, $tabla, $indice)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $st->execute([$tabla, $indice]);
    return (int) $st->fetchColumn() > 0;
}

function existeColumna(PDO $pdo, $tabla, $columna)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$tabla, $columna]);
    return (int) $st->fetchColumn() > 0;
}

function existeFk(PDO $pdo, $tabla, $fk)
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    $st->execute([$tabla, $fk]);
    return (int) $st->fetchColumn() > 0;
}

function existeTabla(PDO $pdo, $tabla)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$tabla]);
    return (int) $st->fetchColumn() > 0;
}

function verificarObjetosEsperados(PDO $pdo, $etapa)
{
    verificar("$etapa: tabla intento_login", true, existeTabla($pdo, 'intento_login'));
    verificar("$etapa: índice uq_permiso_nombre", true, existeIndice($pdo, 'permiso', 'uq_permiso_nombre'));
    verificar("$etapa: índice idx_venta_estado_fecha", true, existeIndice($pdo, 'venta', 'idx_venta_estado_fecha'));
    verificar("$etapa: índice idx_compra_estado_fecha", true, existeIndice($pdo, 'compra', 'idx_compra_estado_fecha'));
    verificar("$etapa: índice idx_sesionusuario_horaingreso", true, existeIndice($pdo, 'sesionusuario', 'idx_sesionusuario_horaingreso'));
    verificar("$etapa: índice uq_sesionusuario_token", true, existeIndice($pdo, 'sesionusuario', 'uq_sesionusuario_token'));
    verificar("$etapa: columna venta.idsucursal", true, existeColumna($pdo, 'venta', 'idsucursal'));
    verificar("$etapa: índice idx_venta_sucursal", true, existeIndice($pdo, 'venta', 'idx_venta_sucursal'));
    verificar("$etapa: FK fk_venta_sucursal", true, existeFk($pdo, 'venta', 'fk_venta_sucursal'));
    verificar("$etapa: columna venta.idusuario_anula", true, existeColumna($pdo, 'venta', 'idusuario_anula'));
    verificar("$etapa: columna venta.fecha_anulacion", true, existeColumna($pdo, 'venta', 'fecha_anulacion'));
    verificar("$etapa: columna venta.motivo_anulacion", true, existeColumna($pdo, 'venta', 'motivo_anulacion'));
    verificar("$etapa: índice idx_venta_usuario_anula", true, existeIndice($pdo, 'venta', 'idx_venta_usuario_anula'));
    verificar("$etapa: FK fk_venta_usuario_anula", true, existeFk($pdo, 'venta', 'fk_venta_usuario_anula'));
    verificar("$etapa: columna token_hash", true, existeColumna($pdo, 'sesionusuario', 'token_hash'));
    verificar("$etapa: columna motivo_cierre", true, existeColumna($pdo, 'sesionusuario', 'motivo_cierre'));
}

$archivos = glob($raiz . '/database/migrations/*.sql');
sort($archivos, SORT_STRING);
verificar('hay migraciones que probar', true, count($archivos) > 0);
verificar('legacy/ no se aplica', [], array_values(array_filter($archivos, fn($f) => str_contains($f, '/legacy/'))));

try {
    soltarBdMig($admin);
    $admin->exec('CREATE DATABASE `' . BD_MIG . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $admin->exec('USE `' . BD_MIG . '`');
    ejecutarScript($admin, file_get_contents($raiz . '/database/schema.sql'));
    $puro = esquema($admin);

    // Sobre un schema actual: dos pasadas sin error y sin cambiar el esquema.
    verificar('schema actual: migraciones, pasada 1 sin errores', [], aplicarMigraciones($admin, $archivos));
    verificar('schema actual: migraciones, pasada 2 sin errores', [], aplicarMigraciones($admin, $archivos));
    verificarObjetosEsperados($admin, 'schema actual');
    verificar('schema actual: esquema idéntico tras migrar', [], diferencias($puro, esquema($admin)));

    // Base preexistente simulada: se quitan los objetos que crean las migraciones y deben reaparecer.
    foreach ([
        'DROP TABLE intento_login',
        'ALTER TABLE permiso DROP INDEX uq_permiso_nombre',
        'ALTER TABLE venta DROP INDEX idx_venta_estado_fecha',
        'ALTER TABLE compra DROP INDEX idx_compra_estado_fecha',
        'ALTER TABLE sesionusuario ADD KEY idx_tmp_usuario (idusuario)',
        'ALTER TABLE sesionusuario DROP INDEX idx_sesionusuario_horaingreso, DROP INDEX uq_sesionusuario_token, DROP INDEX idx_sesionusuario_usuario_estado',
        'ALTER TABLE venta DROP FOREIGN KEY fk_venta_usuario_anula',
        'ALTER TABLE venta DROP INDEX idx_venta_usuario_anula',
        'ALTER TABLE venta DROP COLUMN idusuario_anula, DROP COLUMN fecha_anulacion, DROP COLUMN motivo_anulacion',
        'ALTER TABLE venta DROP FOREIGN KEY fk_venta_sucursal',
        'ALTER TABLE venta DROP INDEX idx_venta_sucursal',
        'ALTER TABLE venta DROP COLUMN idsucursal',
        'ALTER TABLE sesionusuario DROP COLUMN token_hash, DROP COLUMN motivo_cierre',
    ] as $sql) {
        $admin->exec($sql);
    }
    verificar('base antigua: falta intento_login antes de migrar', false, existeTabla($admin, 'intento_login'));
    verificar('base antigua: migraciones, pasada 1 sin errores', [], aplicarMigraciones($admin, $archivos));
    verificar('base antigua: migraciones, pasada 2 sin errores', [], aplicarMigraciones($admin, $archivos));
    verificarObjetosEsperados($admin, 'base antigua');
    // idx_tmp_usuario solo sostenía la FK mientras se quitaba el índice real; no es parte del esquema final.
    $admin->exec('ALTER TABLE sesionusuario DROP INDEX idx_tmp_usuario');
    verificar('base antigua: esquema idéntico al de schema.sql', [], diferencias($puro, esquema($admin)));

    // Esquema anterior a utf8mb4: tablas en utf8 (3 bytes) con datos acentuados. La conversión,
    // aplicada dos veces, deja todo en utf8mb4_general_ci y los bytes de los datos intactos.
    soltarBdMig($admin);
    $admin->exec('CREATE DATABASE `' . BD_MIG . '` CHARACTER SET utf8 COLLATE utf8_general_ci');
    $admin->exec('USE `' . BD_MIG . '`');
    $sqlAntiguo = str_replace(['utf8mb4_general_ci', 'utf8mb4'], ['utf8_general_ci', 'utf8'], file_get_contents($raiz . '/database/schema.sql'));
    ejecutarScript($admin, $sqlAntiguo);
    verificar('esquema utf8: todas las tablas parten en utf8_general_ci', [], coleccionesDistintas($admin, 'utf8_general_ci'));

    $textos = ['Café ñandú', 'Año Ñuñoa ¿qué? ¡sí!', 'Bs € ½ © ✓ — “comillas”'];
    $ins = $admin->prepare('INSERT INTO categoria (nombre) VALUES (?)');
    foreach ($textos as $t) {
        $ins->execute([$t]);
    }
    $admin->prepare('INSERT INTO empresa (nombre, nit, direccion, telefono, email, imagen) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute(['Panadería Ñ', '123', 'Av. Cañoto Nº 5 — ½', '7000000', 'a@b.cc', 'x.png']);
    $antes = volcadoHex($admin);
    verificar('esquema utf8: hay filas con acentos que comparar', true, count($antes) > 3);

    $conversion = [$raiz . '/database/migrations/2026_12_utf8mb4.sql'];
    verificar('utf8mb4: pasada 1 sin errores', [], aplicarMigraciones($admin, $conversion));
    verificar('utf8mb4: pasada 2 sin errores', [], aplicarMigraciones($admin, $conversion));
    verificar('utf8mb4: todas las tablas y columnas en utf8mb4_general_ci', [], coleccionesDistintas($admin, 'utf8mb4_general_ci'));
    verificar('utf8mb4: datos idénticos byte a byte', $antes, volcadoHex($admin));
    verificar('utf8mb4: las tablas siguen siendo InnoDB', [], $admin->query("SELECT TABLE_NAME FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB'")->fetchAll(PDO::FETCH_COLUMN));
    $admin->prepare('INSERT INTO categoria (nombre) VALUES (?)')->execute(["Emoji \u{1F600}"]);
    verificar('utf8mb4: tras convertir se guarda un emoji', "Emoji \u{1F600}",
        $admin->query("SELECT nombre FROM categoria WHERE nombre LIKE 'Emoji%'")->fetchColumn());
} finally {
    $admin->exec('USE mysql');
    soltarBdMig($admin);
    verificar('la BD temporal ya no existe', [], $admin->query("SHOW DATABASES LIKE '" . BD_MIG . "'")->fetchAll(PDO::FETCH_COLUMN));
}

terminarTests();
