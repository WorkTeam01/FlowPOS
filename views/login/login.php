<?php
// Incluir archivo de sesión
require_once __DIR__ . '/../../views/layouts/session.php';

// Verificar si ya hay una sesión activa
if (isAuthenticated()) {
    header('Location: ../../index.php');
    exit;
}

// Incluir la configuración
require_once __DIR__ . '/../../config/config.php';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $appName ?> | Iniciar Sesión</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/fontawesome/all.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/adminlte/adminlte.min.css">
    <!-- Font Awesome Webfonts -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/core/webfonts.css">
    <?php $rutaImg = $URL . 'public/img/'; ?>
    <link rel="icon" type="image/svg+xml" href="<?= $rutaImg ?>favicon.svg">
    <link rel="icon" sizes="any" href="<?= $rutaImg ?>favicon.ico">
    <link rel="apple-touch-icon" href="<?= $rutaImg ?>apple-touch-icon.png">
    <link rel="manifest" href="<?= $rutaImg ?>site.webmanifest">
    <meta name="theme-color" content="#0056b3">
    <!-- iCheck -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
    <!-- Custom login styles -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/modules/login/login.css">
    <!-- Sweetalert2 -->
    <link rel="stylesheet" href="<?= $URL; ?>public/css/plugins/sweetalert2/sweetalert2.min.css">
    <script src="<?= $URL; ?>public/js/plugins/sweetalert2/sweetalert2.min.js"></script>
</head>

<body class="hold-transition login-page">
    <main class="login-box">
        <div class="card card-outline card-primary">
            <div class="card-header text-center">
                <img src="<?= $rutaImg ?>logo_flowpos_horizontal.svg" alt="" class="login-logo">
                <h1 class="sr-only"><?= $appName ?></h1>
                <small class="text-muted d-block mt-1">v<?= htmlspecialchars($appVersion) ?></small>
            </div>
            <div class="card-body login-card-body">
                <p class="login-box-msg">Ingrese sus credenciales para acceder</p>

                <form action="<?= $URL; ?>controllers/auth/login.php" method="post" id="login-form" novalidate>
                    <!-- Token CSRF para protección contra CSRF -->
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <div class="input-group mb-1">
                        <label for="identifier-field" class="sr-only">Email o Número de documento</label>
                        <input type="text" name="identifier" id="identifier-field" class="form-control" placeholder="Email o Número de documento"
                            autocomplete="username" autofocus required aria-describedby="identifier-error">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-user" aria-hidden="true"></span>
                            </div>
                        </div>
                        <div class="invalid-feedback" id="identifier-error"></div>
                    </div>
                    <div class="input-group mt-3 mb-1">
                        <label for="password-field" class="sr-only">Contraseña</label>
                        <input type="password" name="clave" id="password-field" class="form-control" placeholder="Contraseña"
                            autocomplete="current-password" required aria-describedby="password-error">
                        <div class="input-group-append">
                            <button type="button" class="input-group-text password-toggle" id="toggle-password"
                                aria-label="Mostrar contraseña" aria-pressed="false">
                                <span class="fas fa-eye-slash" aria-hidden="true"></span>
                            </button>
                        </div>
                        <div class="invalid-feedback" id="password-error"></div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-block" id="login-submit">
                                <i class="fas fa-sign-in-alt mr-2" aria-hidden="true"></i> Iniciar Sesión
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="login-footer text-center mt-3">
            <p class="text-muted">&copy; <?= date('Y'); ?> <?= $appName ?>. Todos los derechos reservados.</p>
        </div>
    </main>

    <!-- jQuery -->
    <script src="<?= $URL; ?>public/js/lib/jquery/jquery.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="<?= $URL; ?>public/js/lib/bootstrap/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="<?= $URL; ?>public/js/lib/adminlte/adminlte.min.js"></script>

    <!-- Custom login script -->
    <script src="<?= $URL; ?>public/js/modules/login/login.js"></script>

    <?php
    // Incluir mensajes
    require_once __DIR__ . '/../layouts/mensajes.php';
    ?>
</body>

</html>