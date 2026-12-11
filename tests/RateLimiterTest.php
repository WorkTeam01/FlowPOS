<?php

/**
 * Rate limiting del login: bloquea por cuenta (5) y por IP (15) dentro de la
 * ventana de 15 minutos; los fallos viejos y los éxitos no cuentan.
 *
 *   php tests/RateLimiterTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../services/RateLimiterService.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */
vaciarTablas($pdo, ['intento_login']);

$rl = new RateLimiterService();
$cuenta = 'TEST-cuenta@example.invalid';
$ip = '203.0.113.9';

for ($i = 1; $i <= 4; $i++) {
    $rl->registrarFallo($cuenta, "203.0.113.$i");
}
verificar('4 fallos de la cuenta no bloquean', false, $rl->estaBloqueado($cuenta, '198.51.100.1'));

$rl->registrarFallo($cuenta, '203.0.113.5');
verificar('el 5.º fallo bloquea la cuenta', true, $rl->estaBloqueado($cuenta, '198.51.100.1'));
verificar('otra cuenta desde otra IP no se bloquea', false, $rl->estaBloqueado('TEST-otra@example.invalid', '198.51.100.2'));
$minutos = $rl->minutosRestantes($cuenta, '198.51.100.1');
verificar('minutos restantes dentro de la ventana', true, $minutos >= 1 && $minutos <= RateLimiterService::VENTANA_MINUTOS);
verificar('sin bloqueo, 0 minutos', 0, $rl->minutosRestantes('TEST-otra@example.invalid', '198.51.100.2'));

// Fallos fuera de la ventana no cuentan.
$pdo->exec("UPDATE intento_login SET fecha = NOW() - INTERVAL 20 MINUTE WHERE identificador = '$cuenta'");
verificar('fallos de hace 20 min no bloquean', false, $rl->estaBloqueado($cuenta, '198.51.100.1'));

// Los éxitos no cuentan como fallos.
vaciarTablas($pdo, ['intento_login']);
for ($i = 0; $i < 6; $i++) {
    $rl->registrarExito($cuenta, '198.51.100.3');
}
verificar('éxitos no bloquean', false, $rl->estaBloqueado($cuenta, '198.51.100.3'));

// Bloqueo por IP con cuentas distintas.
vaciarTablas($pdo, ['intento_login']);
for ($i = 1; $i <= 14; $i++) {
    $rl->registrarFallo("TEST-c$i@example.invalid", $ip);
}
verificar('14 fallos desde una IP no bloquean', false, $rl->estaBloqueado('TEST-nueva@example.invalid', $ip));
$rl->registrarFallo('TEST-c15@example.invalid', $ip);
verificar('el 15.º fallo bloquea la IP', true, $rl->estaBloqueado('TEST-nueva@example.invalid', $ip));

// Purga: solo borra lo de más de 30 días.
$pdo->exec("UPDATE intento_login SET fecha = NOW() - INTERVAL 31 DAY WHERE identificador = 'TEST-c1@example.invalid'");
$rl->purgar();
verificar('purgar borra solo lo viejo', 14, (int) $pdo->query('SELECT COUNT(*) FROM intento_login')->fetchColumn());

vaciarTablas($pdo, ['intento_login']);
terminarTests();
