<?php
// Incluir el archivo de sesión
require_once __DIR__ . '/session.php';

// Verificar si el usuario está autenticado
requireLogin();

// Obtener datos del usuario actual
$currentUser = getCurrentUser();
$idusuariosesion = $currentUser['id'];

// Incluir el servicio de autorización
require_once __DIR__ . '/../../services/AuthorizationService.php';
$authService = new AuthorizationService();

// Usar la variable global URL
global $URL;

?>

<!DOCTYPE html>

<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= csrfMetaTag() ?>
    <meta name="app-url" content="<?= $URL; ?>">
    <meta name="app-name" content="<?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-version" content="<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-currency" content="<?= htmlspecialchars($appCurrency, ENT_QUOTES, 'UTF-8') ?>">

    <title><?= $appName ?></title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Bootstrap -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/bootstrap/bootstrap.min.css">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/fontawesome/all.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/adminlte/adminlte.min.css">
    <!-- Font Awesome Webfonts -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/core/webfonts.css">
    <?php $sufijoVersion = '?v=' . urlencode($appVersion); ?>
    <link rel="stylesheet" href="<?= $URL; ?>public/css/core/common.css<?= $sufijoVersion ?>">
    <?php $rutaPublic = $URL . 'public/';
    $rutaImg = $rutaPublic . 'img/'; ?>
    <link rel="icon" type="image/svg+xml" href="<?= $rutaImg ?>favicon.svg">
    <link rel="icon" sizes="any" href="<?= $rutaImg ?>favicon.ico">
    <link rel="apple-touch-icon" href="<?= $rutaImg ?>apple-touch-icon.png">
    <link rel="manifest" href="<?= $rutaImg ?>site.webmanifest">
    <meta name="theme-color" content="#0056b3">
    <?php
    // $skip_datatables: opt-out para vistas sin tabla (ver mismo condicional en footer.php).
    $cargar_datatables = !(isset($skip_datatables) && $skip_datatables === true);
    // $skip_select2: opt-out para vistas que no usan Select2 (ver mismo condicional en footer.php).
    $cargar_select2 = !(isset($skip_select2) && $skip_select2 === true);
    ?>
    <?php if ($cargar_datatables): ?>
        <!-- Datatables -->
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/datatables/datatables.min.css">
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/datatables/dataTables.bootstrap4.min.css">
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/datatables/responsive.bootstrap4.min.css">
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/datatables/buttons.bootstrap4.min.css">
    <?php endif; ?>
    <?php if ($cargar_select2): ?>
        <!-- Select2 -->
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/select2/select2.min.css">
        <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/select2/select2-bootstrap4.min.css">
    <?php endif; ?>
    <!-- Sweetalert2 -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/sweetalert2/sweetalert2.min.css">
    <script src="<?= $URL; ?>public/js/plugins/sweetalert2/sweetalert2.min.js"></script>
    <!-- jQuery -->
    <script src="<?= $URL; ?>public/js/lib/jquery/jquery.min.js"></script>

    <!-- Estilos específicos por módulo -->
    <?php if (isset($module_styles) && is_array($module_styles)): ?>
        <?php foreach ($module_styles as $style): ?>
            <link rel="stylesheet" href="<?= $URL; ?>public/css/modules/<?= $style; ?>.css?v=<?= urlencode($appVersion) ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <script src="<?= $URL; ?>public/js/core/app-globals.js"></script>
</head>

<body class="hold-transition sidebar-mini">
    <div class="wrapper">

        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-light" aria-label="Barra de navegación principal">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Alternar menú lateral"><i class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item d-sm-none">
                    <a href="<?= $URL; ?>" class="nav-link" aria-label="Ir al inicio"><img src="<?= $rutaImg ?>logo_flowpos.svg" alt="" height="26"></a>
                </li>
            </ul>

            <!-- Right navbar links -->
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" data-widget="fullscreen" href="#" role="button" aria-label="Pantalla completa">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </a>
                </li>
                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown" aria-label="Menú de usuario">
                        <i class="fas fa-user"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                        <!-- User image -->
                        <li class="user-header">
                            <img src="<?= $URL; ?>public/uploads/usuarios/<?= e($currentUser['imagen']); ?>" loading="eager" class="img-circle elevation-2" alt="User Image">
                            <p>
                                <?= e($currentUser['nombre']); ?>
                                <small><?= e($currentUser['cargo']); ?></small>
                            </p>
                        </li>
                        <!-- Menu Footer-->
                        <li class="user-footer">
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'perfil')) : ?>
                                <a href="<?= $URL; ?>views/usuarios/perfil.php?id=<?= $currentUser['id']; ?>" class="btn btn-default btn-flat">Perfil</a>
                            <?php endif; ?>
                            <a href="#" onclick="submitCsrfForm('<?= $URL; ?>controllers/auth/logout.php', {}); return false;" class="btn btn-default btn-flat float-right">Cerrar Sesión</a>
                        </li>
                    </ul>
                </li>
            </ul>
        </nav>
        <!-- /.navbar -->

        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- Content Wrapper. Contains page content -->
        <main class="content-wrapper">