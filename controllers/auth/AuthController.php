<?php

/**
 * Controlador de Autenticación
 * 
 * Gestiona las operaciones relacionadas con la autenticación de usuarios
 * 
 * @version 1.0
 */
class AuthController
{
    /** Hash sin clave conocida, con el mismo coste que Usuario::CLAVE_COSTO. */
    private const HASH_DESCARTABLE = '$2y$12$K/YUF/QitT4EGMdZzGUnmeGUtDn7zA5yaz.XhnuPCed2AahovC1.2';

    /**
     * Modelo de Usuario
     * @var Usuario
     */
    private $modelo;

    /**
     * Constructor de la clase
     */
    public function __construct()
    {
        // Incluir el modelo de Usuario
        require_once __DIR__ . '/../../models/Usuario.php';
        $this->modelo = new Usuario();

        // Incluir el servicio de rate limiting
        require_once __DIR__ . '/../../services/RateLimiterService.php';

        // Incluir el servicio de tokens de revocación de sesiones
        require_once __DIR__ . '/../../services/SesionTokenService.php';

        // Iniciar sesión si no está iniciada
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Procesa el formulario de login
     */
    public function login()
    {
        global $URL;

        // Verificar si se envió el formulario
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Exigir token CSRF válido (corta la ejecución si falta o es inválido)
            requireCSRF();

            // Validar datos
            $identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
            $clave = isset($_POST['clave']) ? trim($_POST['clave']) : '';
            $errors = [];

            // Validaciones básicas
            if (empty($identifier)) {
                $errors[] = 'Debe ingresar un correo o número de documento';
            }

            if (empty($clave)) {
                $errors[] = 'Debe ingresar una contraseña';
            }

            // Si hay errores básicos, mostrar el primero y redirigir
            if (!empty($errors)) {
                $_SESSION['mensaje'] = $errors[0];
                $_SESSION['icono'] = 'error';
                header('Location: ' . getSafeRedirectBack($URL));
                exit;
            }

            // Rate limiting: identificador normalizado + IP del cliente
            $rateLimiter = new RateLimiterService();
            $identificadorNormalizado = mb_strtolower($identifier);
            $ip = $_SERVER['REMOTE_ADDR'];

            // Purga perezosa de intentos antiguos (~1% de los logins), evita crecimiento indefinido sin cron
            if (random_int(1, 100) === 1) {
                $rateLimiter->purgar();
            }

            if ($rateLimiter->estaBloqueado($identificadorNormalizado, $ip)) {
                $minutos = $rateLimiter->minutosRestantes($identificadorNormalizado, $ip);
                $_SESSION['mensaje'] = "Demasiados intentos fallidos. Intente nuevamente en {$minutos} minuto(s).";
                $_SESSION['icono'] = 'warning';
                header('Location: ' . getSafeRedirectBack($URL));
                exit;
            }

            // bcrypt no admite bytes nulos (trunca al verificar y lanza al hashear):
            // se rechaza igual para cualquier cuenta y cuenta como fallo
            if (str_contains($clave, "\0")) {
                $rateLimiter->registrarFallo($identificadorNormalizado, $ip);
                $_SESSION['mensaje'] = 'Credenciales incorrectas';
                $_SESSION['icono'] = 'error';
                header('Location: ' . getSafeRedirectBack($URL));
                exit;
            }

            // Determinar si el identificador es un correo o un número de documento
            $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);

            // Verificar si el usuario existe (por correo o número de documento)
            $usuario_existe = false;
            $usuario_id = null;

            if ($isEmail) {
                // Es un correo electrónico
                $usuario_existe = $this->modelo->existeCorreo($identifier);
                if ($usuario_existe) {
                    $usuario_id = $this->modelo->obtenerIdPorCorreo($identifier);
                } else {
                    $this->igualarTiempoDeVerificacion($clave);
                    $rateLimiter->registrarFallo($identificadorNormalizado, $ip);
                    $_SESSION['mensaje'] = 'Credenciales incorrectas';
                    $_SESSION['icono'] = 'error';
                    header('Location: ' . getSafeRedirectBack($URL));
                    exit;
                }
            } else {
                // Es un número de documento
                $usuario_existe = $this->modelo->existeNumDocumento($identifier);
                if ($usuario_existe) {
                    $usuario_id = $this->modelo->obtenerIdPorNumDocumento($identifier);
                } else {
                    $this->igualarTiempoDeVerificacion($clave);
                    $rateLimiter->registrarFallo($identificadorNormalizado, $ip);
                    $_SESSION['mensaje'] = 'Credenciales incorrectas';
                    $_SESSION['icono'] = 'error';
                    header('Location: ' . getSafeRedirectBack($URL));
                    exit;
                }
            }

            // Verificar si el usuario está activo
            $estado_usuario = $this->modelo->obtenerEstadoPorId($usuario_id);

            if ($estado_usuario === 0) {
                $rateLimiter->registrarFallo($identificadorNormalizado, $ip);
                // Solo quien conoce la clave aprende que la cuenta está desactivada;
                // si no, la respuesta es idéntica a la de un usuario inexistente
                $claveValida = $this->modelo->verificarClaveUsuario($usuario_id, $clave);
                if (!$claveValida) {
                    $this->modelo->completarTiempoDeVerificacion($usuario_id);
                }
                $_SESSION['mensaje'] = $claveValida
                    ? 'Su cuenta está desactivada. Contacte al administrador.'
                    : 'Credenciales incorrectas';
                $_SESSION['icono'] = $claveValida ? 'warning' : 'error';
                header('Location: ' . getSafeRedirectBack($URL));
                exit;
            }

            // Verificar credenciales completas (identificador y contraseña)
            if ($isEmail) {
                $usuario = $this->modelo->loginPorCorreo($identifier, $clave);
            } else {
                $usuario = $this->modelo->loginPorNumDocumento($identifier, $clave);
            }

            if ($usuario) {
                // Rate limiting: registrar éxito (resetea implícitamente el conteo por ventana)
                $rateLimiter->registrarExito($identificadorNormalizado, $ip);

                // Solo aquí se conoce la clave en claro para renovar un hash antiguo
                if (Usuario::claveDesactualizada($usuario['clave'])) {
                    $this->modelo->actualizarClave((int) $usuario['idusuario'], $clave);
                }

                // Iniciar sesión
                if (!$this->iniciarSesion($usuario)) {
                    $_SESSION['mensaje'] = 'No se pudo iniciar su sesión. Intente nuevamente.';
                    $_SESSION['icono'] = 'error';
                    header('Location: ' . getSafeRedirectBack($URL));
                    exit;
                }

                // Redirigir al dashboard
                $_SESSION['mensaje'] = 'Bienvenido al sistema ' . $_SESSION['usuario_nombre'];
                $_SESSION['icono'] = 'success';
                header('Location: ../../');
            } else {
                $rateLimiter->registrarFallo($identificadorNormalizado, $ip);
                $this->modelo->completarTiempoDeVerificacion($usuario_id);
                $_SESSION['mensaje'] = 'Credenciales incorrectas';
                $_SESSION['icono'] = 'error';
                header('Location: ' . getSafeRedirectBack($URL));
            }
            exit;
        }

        // Si no se envió el formulario, redirigir al login
        header('Location: ../../views/login/login.php');
    }

    /**
     * Gasta el mismo tiempo de bcrypt que una verificación real.
     *
     * Sin esto, un usuario inexistente responde más rápido que uno existente
     * con clave incorrecta y el tiempo de respuesta delata qué cuentas existen.
     */
    private function igualarTiempoDeVerificacion($clave)
    {
        password_verify($clave, self::HASH_DESCARTABLE);
    }

    /**
     * Inicia la sesión del usuario
     * 
     * @param array $usuario Datos del usuario
     * @return bool false si no se pudo registrar la sesión en BD (no hay login)
     */
    private function iniciarSesion($usuario)
    {
        // Regenerar ID de sesión para evitar session fixation
        session_regenerate_id(true);

        // Registrar la sesión en BD y obtener su token de revocación.
        // Sin fila de auditoría no hay sesión: el login se aborta para no
        // dejar cuentas que ningún panel podrá cerrar.
        $sesionTokenService = new SesionTokenService();
        $token = $sesionTokenService->registrar(
            (int) $usuario['idusuario'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        );

        if ($token === null) {
            return false;
        }

        // Purga perezosa de sesiones cerradas antiguas (~1% de los logins), sin cron
        if (random_int(1, 100) === 1) {
            $sesionTokenService->purgarCerradas();
        }

        // El token en claro vive solo en esta sesión PHP; en BD está su SHA-256
        $_SESSION[SesionTokenService::CLAVE_SESION] = $token;

        // Guardar datos del usuario en la sesión
        $_SESSION['usuario_id'] = $usuario['idusuario'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_correo'] = $usuario['correo'];
        $_SESSION['usuario_rol'] = $usuario['rol_nombre'] ?? null;
        $_SESSION['usuario_idrol'] = $usuario['idrol'] ?? null;
        $_SESSION['usuario_dashboard'] = $usuario['rol_dashboard'] ?? 'dashboard_general.php';
        $_SESSION['usuario_imagen'] = $usuario['imagen'] ?? 'user_default.jpg';
        $_SESSION['usuario_sucursal'] = $usuario['idsucursal'] ?? null;
        $_SESSION['autenticado'] = true;

        // Registrar último acceso
        $_SESSION['ultimo_acceso'] = time();

        // Registrar IP y User Agent para seguridad adicional
        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];

        return true;
    }

    /**
     * Cierra la sesión del usuario
     */
    public function logout()
    {
        // Cerrar solo la fila de ESTA sesión (por su token), no la última
        // activa del usuario: puede haber varias sesiones concurrentes.
        if (isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true) {
            (new SesionTokenService())->cerrarPorToken(SesionTokenService::MOTIVO_LOGOUT);
        }

        // Eliminar todas las variables de sesión
        $_SESSION = array();

        // Destruir la cookie de sesión si existe
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destruir la sesión
        session_destroy();

        // Redirigir al login
        header('Location: ../../views/login/login.php');
        exit;
    }
}
