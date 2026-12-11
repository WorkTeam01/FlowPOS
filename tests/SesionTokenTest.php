<?php

/**
 * Revocación de sesiones: el token solo valida mientras su fila está activa, el
 * primer motivo de cierre gana y la purga nunca toca las activas.
 *
 *   php tests/SesionTokenTest.php
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../services/SesionTokenService.php';

/** @var PDO $pdo Lo define tests/bootstrap.php. */
vaciarTablas($pdo, ['sesionusuario']);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

$memo = new ReflectionProperty(SesionTokenService::class, 'memoEstado');
$memo->setAccessible(true);
$servicio = new SesionTokenService();
$estado = function () use ($servicio, $memo) {
    $memo->setValue(null, null); // el estado se memoriza por request
    return $servicio->estadoValidacion();
};
$fila = fn($id) => $pdo->query("SELECT estado, motivo_cierre FROM sesionusuario WHERE idsesion = $id")->fetch();

$_SESSION = [];
verificar('sin token en la sesión: ausente', 'ausente', $estado());

$token = $servicio->registrar(9001, '203.0.113.1', 'TEST-agente');
$_SESSION[SesionTokenService::CLAVE_SESION] = $token;
$id = $_SESSION[SesionTokenService::CLAVE_FILA];
verificar('token de 64 hex', 1, preg_match('/^[0-9a-f]{64}$/', $token));
verificar('con fila activa: ok', 'ok', $estado());
verificar('en BD solo va el hash', SesionTokenService::hashear($token), $pdo->query("SELECT token_hash FROM sesionusuario WHERE idsesion = $id")->fetchColumn());

$_SESSION[SesionTokenService::CLAVE_SESION] = SesionTokenService::generar();
verificar('token desconocido: revocada', 'revocada', $estado());
$_SESSION[SesionTokenService::CLAVE_SESION] = $token;

$servicio->cerrarPorUsuario(9001, SesionTokenService::MOTIVO_ADMIN_USUARIO);
verificar('tras cerrar por usuario: revocada', 'revocada', $estado());
verificar('motivo registrado', ['estado' => 0, 'motivo_cierre' => 'admin_user'], $fila($id));

$servicio->cerrarPorId($id, SesionTokenService::MOTIVO_LOGOUT);
verificar('el primer motivo gana', 'admin_user', $fila($id)['motivo_cierre']);

// Purga: cerradas viejas se borran, activas no.
$viejaCerrada = $servicio->registrar(9002, '203.0.113.2', 'TEST-agente');
$idViejaCerrada = $_SESSION[SesionTokenService::CLAVE_FILA];
$servicio->cerrarPorId($idViejaCerrada, SesionTokenService::MOTIVO_LOGOUT);
$servicio->registrar(9003, '203.0.113.3', 'TEST-agente');
$idViejaActiva = $_SESSION[SesionTokenService::CLAVE_FILA];
$pdo->exec("UPDATE sesionusuario SET horaingreso = NOW() - INTERVAL 200 DAY WHERE idsesion IN ($idViejaCerrada, $idViejaActiva)");
verificar('purga una cerrada vieja', 1, $servicio->purgarCerradas());
verificar('la activa vieja sigue', 1, (int) $pdo->query("SELECT COUNT(*) FROM sesionusuario WHERE idsesion = $idViejaActiva")->fetchColumn());

vaciarTablas($pdo, ['sesionusuario']);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
terminarTests();
