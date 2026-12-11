<?php

/**
 * Menú lateral de AdminLTE. Lo incluye header.php, que ya definió estas variables.
 *
 * @var string $URL
 * @var string $appName
 * @var string $rutaPublic
 * @var string $sufijoVersion
 * @var int $idusuariosesion
 * @var AuthorizationService $authService
 */
?>
<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-light-primary elevation-1">
    <!-- Brand Logo -->
    <a href="<?= $URL; ?>" class="brand-link">
        <img src="<?= $URL; ?>public/img/logo_flowpos.svg" loading="eager" alt="Logo de FlowPOS" class="brand-image elevation-0">
        <span class="brand-text"><?= $appName ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">

        <!-- Sidebar Menu -->
        <nav class="mt-4" aria-label="Menú lateral">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" data-accordion="false">

                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="<?= $URL; ?>" class="nav-link">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <!-- Ventas -->
                <?php if (
                    $authService->tienePermisoNombre($idusuariosesion, 'ventas') ||
                    $authService->tienePermisoNombre($idusuariosesion, 'clientes')
                ) : ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-cash-register"></i>
                            <p>
                                Ventas
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <!-- Nueva Venta -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'ventas')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/ventas/create.php" class="nav-link">
                                        <i class="fas fa-plus nav-icon"></i>
                                        <p>Nueva venta</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <!-- Ventas -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'ventas')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/ventas" class="nav-link">
                                        <i class="fas fa-list nav-icon"></i>
                                        <p>Historial de ventas</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <!-- Clientes -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'clientes')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/clientes" class="nav-link">
                                        <i class="nav-icon fas fa-users"></i>
                                        <p>Clientes</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Inventario -->
                <?php if ($authService->tienePermisoNombre($idusuariosesion, 'productos') || $authService->tienePermisoNombre($idusuariosesion, 'categorias')) : ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>
                                Inventario
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <!-- Productos -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'productos')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/productos" class="nav-link">
                                        <i class="fas fa-shoe-prints nav-icon"></i>
                                        <p>Productos</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <!-- Categorías -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'categorias')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/categorias" class="nav-link">
                                        <i class="fas fa-tags nav-icon"></i>
                                        <p>Categorías</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Compras -->
                <?php if ($authService->tienePermisoNombre($idusuariosesion, 'compras')) : ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-shopping-cart"></i>
                            <p>
                                Compras
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <!-- Nueva Compra -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'compras')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/compras/create.php" class="nav-link">
                                        <i class="fas fa-plus nav-icon"></i>
                                        <p>Nueva compra</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <!-- Historial de Compras -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'compras')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/compras" class="nav-link">
                                        <i class="fas fa-list nav-icon"></i>
                                        <p>Historial de compras</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Configuración -->
                <?php if ($authService->tienePermisoNombre($idusuariosesion, 'empresa') || $authService->tienePermisoNombre($idusuariosesion, 'sucursales')) : ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-cogs"></i>
                            <p>
                                Configuración
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <!-- Empresa -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'empresa')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/empresa" class="nav-link">
                                        <i class="fas fa-building nav-icon"></i>
                                        <p>Empresa</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <!-- Sucursales -->
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'sucursales')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/sucursales" class="nav-link">
                                        <i class="fas fa-store-alt nav-icon"></i>
                                        <p>Sucursales</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Administración -->
                <?php if ($authService->tienePermisoNombre($idusuariosesion, 'usuarios') || $authService->tienePermisoNombre($idusuariosesion, 'permisos') || $authService->tienePermisoNombre($idusuariosesion, 'sesiones') || $authService->esAdministrador($idusuariosesion)) : ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>
                                Administración
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'usuarios')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/usuarios" class="nav-link">
                                        <i class="fas fa-user-alt nav-icon"></i>
                                        <p>Usuarios</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php // Solo administradores: la matriz rol×permiso permite auto-escalada
                            // si un supervisor con el permiso 'permisos' pudiera tocarla. 
                            ?>
                            <?php if ($authService->esAdministrador($idusuariosesion)) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/roles" class="nav-link">
                                        <i class="fas fa-user-tag nav-icon"></i>
                                        <p>Roles</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'permisos')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/permisos" class="nav-link">
                                        <i class="fas fa-key nav-icon"></i>
                                        <p>Permisos</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($authService->tienePermisoNombre($idusuariosesion, 'sesiones')) : ?>
                                <li class="nav-item">
                                    <a href="<?= $URL; ?>views/sesiones" class="nav-link">
                                        <i class="fas fa-user-clock nav-icon"></i>
                                        <p>Sesiones</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

<script src="<?= $rutaPublic ?>js/core/sidebar-activo.js<?= $sufijoVersion ?>"></script>