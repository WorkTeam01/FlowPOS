<?php
require_once __DIR__ . '/../../views/layouts/session.php';

requireLogin();

require_once __DIR__ . '/../../services/AuthorizationService.php';
$authService = new AuthorizationService();
if (!$authService->tienePermisoNombre($_SESSION['usuario_id'], 'ventas') && !$authService->esAdministrador($_SESSION['usuario_id'])) {
    $_SESSION['mensaje'] = 'No tiene permisos para realizar esta acción.';
    $_SESSION['icono'] = 'error';
    header('Location: ' . $URL . 'index.php');
    exit;
}

requireCSRF();

require_once __DIR__ . '/VentaController.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id_venta = filter_var($_POST['id'], FILTER_VALIDATE_INT);

    if ($id_venta === false) {
        $_SESSION['mensaje'] = 'ID de venta inválido.';
        $_SESSION['icono'] = 'error';
        header('Location: ' . $URL . 'views/ventas/index.php');
        exit;
    }

    // El rol y la propiedad de la venta los valida anularComo (barrera real, probada por test).
    $controller = new VentaController();
    $resultado = $controller->anularComo($id_venta, $_SESSION['usuario_id'], $_SESSION['usuario_rol'] ?? '', $_POST['motivo'] ?? '');

    $_SESSION['mensaje'] = $resultado['message'];
    $_SESSION['icono'] = $resultado['icon'];
} else {
    $_SESSION['mensaje'] = 'Acción no permitida.';
    $_SESSION['icono'] = 'warning';
}

header('Location: ' . $URL . 'views/ventas/index.php');
exit;
