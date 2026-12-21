<?php

/**
 * Todo endpoint de escritura de controllers/ debe declarar su guard CSRF y su
 * control de permiso (requireAjaxEndpoint con permiso o null, tienePermisoNombre
 * o esAdministrador); un script nuevo sin ellos falla aquí. Estático: no toca la BD.
 *
 *   php tests/GuardEndpointsTest.php
 */

function verificar($nombre, $esperado, $real)
{
    $ok = $esperado === $real;
    echo ($ok ? 'OK    ' : 'FALLA ') . $nombre . ($ok ? '' : ': esperado ' . json_encode($esperado) . ', real ' . json_encode($real)) . "\n";
    if (!$ok) {
        $GLOBALS['fallos'][] = $nombre;
    }
}

$GLOBALS['fallos'] = [];
$raiz = dirname(__DIR__) . '/controllers';
$sinGuard = [];
$sinPermiso = [];
$revisados = 0;

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) as $archivo) {
    $nombre = $archivo->getFilename();
    // Clases de controlador y endpoints de solo lectura (GET) no escriben.
    if ($archivo->getExtension() !== 'php' || substr($nombre, -14) === 'Controller.php' || $nombre === 'DashboardBase.php' || strpos($nombre, 'get_') === 0) {
        continue;
    }
    $revisados++;
    // Sin comentarios: mencionar el guard en uno no lo instala.
    $codigo = '';
    foreach (token_get_all(file_get_contents($archivo->getPathname())) as $t) {
        if (!is_array($t) || !in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            $codigo .= is_array($t) ? $t[1] : $t;
        }
    }
    if (!preg_match('/\b(requireAjaxEndpoint|requireCSRF|verifyCSRFToken)\s*\(/', $codigo)) {
        $sinGuard[] = substr($archivo->getPathname(), strlen($raiz) + 1);
    }
    // requireAjaxEndpoint() sin argumentos no exige permiso: debe llevar el módulo o null (administrador).
    if (!preg_match('/\brequireAjaxEndpoint\s*\(\s*(null\b|[\'"])/', $codigo) && !preg_match('/\b(tienePermisoNombre|esAdministrador)\s*\(/', $codigo)) {
        $sinPermiso[] = substr($archivo->getPathname(), strlen($raiz) + 1);
    }
}

verificar('hay endpoints que revisar', true, $revisados > 20);
sort($sinGuard);
// El CSRF del login lo exige AuthController, que login.php invoca.
verificar('endpoints de escritura sin guard CSRF', [], array_values(array_diff($sinGuard, ['auth/login.php'])));

sort($sinPermiso);
// Sin control de permiso por diseño:
// - auth/login.php y auth/logout.php: actúan sobre la propia sesión; la autenticación la hace AuthController.
// - usuarios/ajax_cambiar_clave_perfil.php: solo cambia la clave del usuario autenticado (id de la sesión).
$sinPermisoPorDiseno = ['auth/login.php', 'auth/logout.php', 'usuarios/ajax_cambiar_clave_perfil.php'];
verificar('endpoints de escritura sin control de permiso', [], array_values(array_diff($sinPermiso, $sinPermisoPorDiseno)));

exit($GLOBALS['fallos'] ? 1 : 0);
