<?php

/**
 * La cookie de sesión lleva Secure cuando APP_URL es https o la petición llegó
 * por HTTPS, y no la lleva en http local.
 *
 * Uso: php tests/SesionCookieTest.php
 */

require_once __DIR__ . '/bootstrap.php';
// session.php arranca la sesión; debe cargarse antes de cualquier salida.
require_once __DIR__ . '/../views/layouts/session.php';

verificar('APP_URL https => Secure', true, cookieSesionSegura('https://tienda.example/', null));
verificar('APP_URL HTTPS en mayúsculas => Secure', true, cookieSesionSegura('HTTPS://tienda.example/', null));
verificar('http sin HTTPS => sin Secure', false, cookieSesionSegura('http://localhost/FlowPOS/', null));
verificar('http con HTTPS=off => sin Secure', false, cookieSesionSegura('http://localhost/FlowPOS/', 'off'));
verificar('http local con HTTPS=on (proxy o TLS directo) => Secure', true, cookieSesionSegura('http://localhost/FlowPOS/', 'on'));

// El arranque debe usar el helper, no volver a decidir por su cuenta
$codigo = file_get_contents(__DIR__ . '/../views/layouts/session.php');
verificar('session_set_cookie_params usa cookieSesionSegura()', 1, preg_match('/\'secure\'\s*=>\s*cookieSesionSegura\(/', $codigo));

terminarTests();
