<?php

/**
 * Modelo Usuario
 * 
 * Gestiona las operaciones relacionadas con los usuarios en la base de datos
 * 
 * @version 1.0
 */

// Incluir la clase Conexion
require_once __DIR__ . '/../config/conexion.php';

class Usuario
{
    /**
     * Longitud mínima de una clave nueva. Es la única definición: controladores,
     * vistas y scripts la leen de aquí. Las claves ya guardadas más cortas siguen
     * sirviendo para iniciar sesión (el login no valida longitud en el servidor).
     */
    public const CLAVE_MIN_LONGITUD = 8;

    /**
     * Coste de bcrypt fijo: el valor por defecto cambia entre versiones de PHP y el
     * hash descartable del login debe costar lo mismo que los reales.
     */
    public const CLAVE_COSTO = 12;

    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conexion;

    /**
     * Tabla de usuarios en la base de datos
     * @var string
     */
    private $tabla = 'usuarios';

    /**
     * Último error ocurrido
     * @var string
     */
    private $lastError = '';

    /**
     * Constructor de la clase
     */
    public function __construct()
    {
        $this->conexion = Conexion::getInstance()->getConnection();
    }

    /**
     * Obtiene el último error ocurrido
     * 
     * @return string Mensaje de error
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Normaliza los datos de entrada (trim). No escapa HTML: el escape se hace al mostrar con e().
     * La clave tampoco se escapa: se compara con la confirmación y se hashea tal como se tecleó.
     * 
     * @param array $datos Datos a sanitizar
     * @return array Datos sanitizados
     */
    public function sanitizarDatos($datos)
    {
        $sanitized = [];
        foreach ($datos as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Obtiene todos los usuarios
     * 
     * @return array Lista de usuarios
     */
    public function getAll()
    {
        try {
            $query = "SELECT u.*, CONCAT(UPPER(LEFT(r.nombre,1)), SUBSTRING(r.nombre,2)) AS cargo
                     FROM {$this->tabla} u
                     LEFT JOIN rol r ON r.idrol = u.idrol
                     ORDER BY u.idusuario DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene un usuario por su ID
     * 
     * @param int $id ID del usuario
     * @return array|bool Datos del usuario o false si no existe
     */
    public function getById($id)
    {
        try {
            $query = "SELECT u.*, CONCAT(UPPER(LEFT(r.nombre,1)), SUBSTRING(r.nombre,2)) AS cargo
                     FROM {$this->tabla} u
                     LEFT JOIN rol r ON r.idrol = u.idrol
                     WHERE u.idusuario = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Crea un nuevo usuario
     * 
     * @param array $datos Datos del usuario
     * @return bool True si se creó correctamente, False en caso contrario
     */
    public function crear($datos)
    {
        try {
            // Encriptar la contraseña
            $clave_hash = self::hashearClave($datos['clave']);

            $query = "INSERT INTO {$this->tabla} (nombre, apellidopaterno, apellidomaterno, tipodocumento, numdocumento,
                      direccion, telefono, correo, idrol, clave, imagen, idsucursal, estado)
                      VALUES (:nombre, :apellidopaterno, :apellidomaterno, :tipodocumento, :numdocumento,
                      :direccion, :telefono, :correo, :idrol, :clave, :imagen, :idsucursal, :estado)";

            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
            $stmt->bindParam(':apellidopaterno', $datos['apellidopaterno'], PDO::PARAM_STR);
            $stmt->bindParam(':tipodocumento', $datos['tipodocumento'], PDO::PARAM_STR);
            $stmt->bindParam(':numdocumento', $datos['numdocumento'], PDO::PARAM_STR);

            if (empty($datos['apellidomaterno'])) {
                $stmt->bindValue(':apellidomaterno', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':apellidomaterno', $datos['apellidomaterno'], PDO::PARAM_STR);
            }

            // Manejar valores nulos correctamente
            if (empty($datos['direccion'])) {
                $stmt->bindValue(':direccion', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':direccion', $datos['direccion'], PDO::PARAM_STR);
            }

            if (empty($datos['telefono'])) {
                $stmt->bindValue(':telefono', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':telefono', $datos['telefono'], PDO::PARAM_STR);
            }

            if (empty($datos['correo'])) {
                $stmt->bindValue(':correo', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':correo', $datos['correo'], PDO::PARAM_STR);
            }

            $stmt->bindParam(':idrol', $datos['idrol'], PDO::PARAM_INT);

            if (empty($datos['imagen'])) {
                $stmt->bindValue(':imagen', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':imagen', $datos['imagen'], PDO::PARAM_STR);
            }

            if (empty($datos['idsucursal'])) {
                $stmt->bindValue(':idsucursal', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':idsucursal', $datos['idsucursal'], PDO::PARAM_INT);
            }

            $stmt->bindParam(':clave', $clave_hash, PDO::PARAM_STR);
            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Actualiza un usuario existente
     * 
     * @param int $id ID del usuario
     * @param array $datos Datos del usuario
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizar($id, $datos)
    {
        try {
            $query = "UPDATE {$this->tabla} SET 
                      nombre = :nombre, 
                      apellidopaterno = :apellidopaterno, 
                      apellidomaterno = :apellidomaterno, 
                      tipodocumento = :tipodocumento, 
                      numdocumento = :numdocumento, 
                      direccion = :direccion, 
                      telefono = :telefono, 
                      correo = :correo,
                      idrol = :idrol,
                      imagen = :imagen,
                      idsucursal = :idsucursal,
                      estado = :estado
                      WHERE idusuario = :id";

            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
            $stmt->bindParam(':apellidopaterno', $datos['apellidopaterno'], PDO::PARAM_STR);
            $stmt->bindParam(':tipodocumento', $datos['tipodocumento'], PDO::PARAM_STR);
            $stmt->bindParam(':numdocumento', $datos['numdocumento'], PDO::PARAM_STR);

            if (empty($datos['apellidomaterno'])) {
                $stmt->bindValue(':apellidomaterno', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':apellidomaterno', $datos['apellidomaterno'], PDO::PARAM_STR);
            }

            // Manejar valores nulos correctamente para campos opcionales
            if (empty($datos['direccion'])) {
                $stmt->bindValue(':direccion', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':direccion', $datos['direccion'], PDO::PARAM_STR);
            }

            if (empty($datos['telefono'])) {
                $stmt->bindValue(':telefono', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':telefono', $datos['telefono'], PDO::PARAM_STR);
            }

            if (empty($datos['correo'])) {
                $stmt->bindValue(':correo', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':correo', $datos['correo'], PDO::PARAM_STR);
            }

            $stmt->bindParam(':idrol', $datos['idrol'], PDO::PARAM_INT);

            // Para la imagen, también es bueno manejar el null explícitamente
            if (empty($datos['imagen'])) {
                $stmt->bindValue(':imagen', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':imagen', $datos['imagen'], PDO::PARAM_STR);
            }

            if (empty($datos['idsucursal'])) {
                $stmt->bindValue(':idsucursal', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':idsucursal', $datos['idsucursal'], PDO::PARAM_INT);
            }

            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_INT);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /** Hash de una clave con el algoritmo y coste vigentes. */
    public static function hashearClave($clave): string
    {
        return password_hash($clave, PASSWORD_BCRYPT, ['cost' => self::CLAVE_COSTO]);
    }

    /** Indica si un hash guardado quedó con un algoritmo o coste anterior. */
    public static function claveDesactualizada(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => self::CLAVE_COSTO]);
    }

    /**
     * Actualiza la contraseña de un usuario
     * 
     * @param int $id ID del usuario
     * @param string $clave Nueva contraseña
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarClave($id, $clave)
    {
        try {
            // Encriptar la nueva contraseña
            $clave_hash = self::hashearClave($clave);

            $query = "UPDATE {$this->tabla} SET clave = :clave WHERE idusuario = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':clave', $clave_hash, PDO::PARAM_STR);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Actualiza el estado de un usuario
     * 
     * @param int $id ID del usuario
     * @param int $estado Nuevo estado (1: activo, 0: inactivo)
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarEstado($id, $estado)
    {
        try {
            $sql = "UPDATE {$this->tabla} SET estado = :estado WHERE idusuario = :idusuario";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
            $stmt->bindParam(':idusuario', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Activa un usuario
     * 
     * @param int $id ID del usuario
     * @return bool True si se activó correctamente, False en caso contrario
     */
    public function activar($id)
    {
        return $this->actualizarEstado($id, 1);
    }

    /**
     * Desactiva un usuario
     * 
     * @param int $id ID del usuario
     * @return bool True si se desactivó correctamente, False en caso contrario
     */
    public function desactivar($id)
    {
        return $this->actualizarEstado($id, 0);
    }

    /**
     * Verifica si existe un usuario con el correo especificado
     * 
     * @param string $correo Correo electrónico
     * @param int $id_excluir ID del usuario a excluir de la verificación (opcional)
     * @return bool True si existe, False en caso contrario
     */
    public function existeCorreo($correo, $id_excluir = null)
    {
        try {
            if ($id_excluir) {
                $query = "SELECT COUNT(*) FROM {$this->tabla} WHERE correo = :correo AND idusuario != :id";
                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
                $stmt->bindParam(':id', $id_excluir, PDO::PARAM_INT);
            } else {
                $query = "SELECT COUNT(*) FROM {$this->tabla} WHERE correo = :correo";
                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
            }

            $stmt->execute();
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Verifica si existe un usuario con el número de documento dado
     * 
     * @param string $numDocumento Número de documento a verificar
     * @return bool True si existe, False en caso contrario
     */
    public function existeNumDocumento($numDocumento)
    {
        try {
            $query = "SELECT COUNT(*) FROM usuarios WHERE numdocumento = :numdocumento";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':numdocumento', $numDocumento, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Obtiene el ID de un usuario por su número de documento
     * 
     * @param string $numDocumento Número de documento del usuario
     * @return int|null ID del usuario o null si no existe
     */
    public function obtenerIdPorNumDocumento($numDocumento)
    {
        try {
            $query = "SELECT idusuario FROM usuarios WHERE numdocumento = :numdocumento";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':numdocumento', $numDocumento, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Obtiene el ID de un usuario por su correo electrónico
     * 
     * @param string $correo Correo electrónico del usuario
     * @return int|null ID del usuario o null si no existe
     */
    public function obtenerIdPorCorreo($correo)
    {
        try {
            $query = "SELECT idusuario FROM usuarios WHERE correo = :correo";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Obtiene el estado de un usuario por su ID
     * 
     * @param int $id ID del usuario
     * @return int|null Estado del usuario (1: activo, 0: inactivo) o null si no existe
     */
    public function obtenerEstadoPorId($id)
    {
        try {
            $query = "SELECT estado FROM usuarios WHERE idusuario = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Cuenta los usuarios activos con rol administrador, sin contar a uno dado
     *
     * @param int $excluirId ID de usuario a excluir del conteo
     * @return int Cantidad de otros administradores activos
     */
    public function contarOtrosAdministradoresActivos($excluirId)
    {
        try {
            $stmt = $this->conexion->prepare(
                "SELECT COUNT(*) FROM usuarios u
                 JOIN rol r ON r.idrol = u.idrol
                 WHERE r.es_admin = 1 AND r.estado = 1 AND u.estado = 1 AND u.idusuario <> :id"
            );
            $stmt->bindParam(':id', $excluirId, PDO::PARAM_INT);
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    /**
     * Comprueba la contraseña de un usuario sin importar su estado
     *
     * @param int $id ID del usuario
     * @param string $clave Contraseña en texto plano
     * @return bool True si coincide con el hash guardado
     */
    public function verificarClaveUsuario($id, $clave)
    {
        try {
            $stmt = $this->conexion->prepare("SELECT clave FROM usuarios WHERE idusuario = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $hash = $stmt->fetchColumn();
            return $hash && password_verify($clave, $hash);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Tras un fallo contra un hash de coste menor, gasta el trabajo de bcrypt que
     * falta para igualar CLAVE_COSTO; sin esto la cuenta responde antes que un
     * usuario inexistente y se delata. Cada coste duplica al anterior, así que
     * sumar los costes desde el guardado hasta CLAVE_COSTO - 1 completa la diferencia.
     *
     * El coste de bcrypt no depende de la clave, así que se hashea un relleno.
     *
     * @param int $id ID del usuario
     */
    public function completarTiempoDeVerificacion($id): void
    {
        try {
            $stmt = $this->conexion->prepare("SELECT clave FROM {$this->tabla} WHERE idusuario = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $costo = password_get_info((string) $stmt->fetchColumn())['options']['cost'] ?? null;

            for ($i = $costo ?? self::CLAVE_COSTO; $i < self::CLAVE_COSTO; $i++) {
                password_hash('relleno', PASSWORD_BCRYPT, ['cost' => $i]);
            }
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
        }
    }

    /**
     * Verifica las credenciales de un usuario por correo electrónico
     * 
     * @param string $correo Correo electrónico del usuario
     * @param string $clave Contraseña del usuario
     * @return array|bool Datos del usuario si las credenciales son correctas, False en caso contrario
     */
    public function loginPorCorreo($correo, $clave)
    {
        try {
            $query = "SELECT u.*, r.dashboard AS rol_dashboard, r.nombre AS rol_nombre
                     FROM usuarios u
                     LEFT JOIN rol r ON r.idrol = u.idrol
                     WHERE u.correo = :correo AND u.estado = 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
            $stmt->execute();

            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($clave, $usuario['clave'])) {
                return $usuario;
            }

            return false;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Verifica las credenciales de un usuario por número de documento
     * 
     * @param string $numDocumento Número de documento del usuario
     * @param string $clave Contraseña del usuario
     * @return array|bool Datos del usuario si las credenciales son correctas, False en caso contrario
     */
    public function loginPorNumDocumento($numDocumento, $clave)
    {
        try {
            $query = "SELECT u.*, r.dashboard AS rol_dashboard, r.nombre AS rol_nombre
                     FROM usuarios u
                     LEFT JOIN rol r ON r.idrol = u.idrol
                     WHERE u.numdocumento = :numdocumento AND u.estado = 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':numdocumento', $numDocumento, PDO::PARAM_STR);
            $stmt->execute();

            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($clave, $usuario['clave'])) {
                return $usuario;
            }

            return false;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Verifica si existe un usuario con el mismo tipo y número de documento
     * 
     * @param string $tipodocumento Tipo de documento
     * @param string $numdocumento Número de documento
     * @param int $id_excluir ID del usuario a excluir de la verificación (opcional)
     * @return bool True si existe, False en caso contrario
     */
    public function existeTipoDocumento($tipodocumento, $numdocumento, $id_excluir = null)
    {
        try {
            if ($id_excluir) {
                $query = "SELECT COUNT(*) FROM {$this->tabla} WHERE tipodocumento = :tipodocumento AND numdocumento = :numdocumento AND idusuario != :id";
                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':tipodocumento', $tipodocumento, PDO::PARAM_STR);
                $stmt->bindParam(':numdocumento', $numdocumento, PDO::PARAM_STR);
                $stmt->bindParam(':id', $id_excluir, PDO::PARAM_INT);
            } else {
                $query = "SELECT COUNT(*) FROM {$this->tabla} WHERE tipodocumento = :tipodocumento AND numdocumento = :numdocumento";
                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':tipodocumento', $tipodocumento, PDO::PARAM_STR);
                $stmt->bindParam(':numdocumento', $numdocumento, PDO::PARAM_STR);
            }

            $stmt->execute();
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Valida los datos del usuario antes de crear o actualizar
     * 
     * @param array $datos Datos del usuario
     * @param int $id_excluir ID del usuario a excluir de la validación (opcional)
     * @return array Lista de errores encontrados
     */
    public function validarDatos($datos, $id_excluir = null)
    {
        $errores = [];

        // Determinar si es una creación o actualización
        $es_actualizacion = ($id_excluir !== null);

        // Validar campos obligatorios (más estricto para creación que para actualización)
        if (!$es_actualizacion) {
            // Validación para creación de usuario
            if (
                empty($datos['nombre']) ||
                empty($datos['apellidopaterno']) ||
                empty($datos['tipodocumento']) ||
                empty($datos['numdocumento']) ||
                empty($datos['correo']) ||
                empty($datos['idrol']) ||
                empty($datos['clave'])
            ) {
                $errores[] = 'Todos los campos obligatorios deben estar completos';
            }
        } else {
            // Validación para actualización de usuario
            // Solo validar los campos que están presentes y no vacíos
            $campos_obligatorios = ['nombre', 'apellidopaterno', 'tipodocumento', 'numdocumento', 'correo', 'idrol'];
            $campos_faltantes = [];

            foreach ($campos_obligatorios as $campo) {
                if (isset($datos[$campo]) && empty($datos[$campo])) {
                    $campos_faltantes[] = $campo;
                }
            }

            if (!empty($campos_faltantes)) {
                $errores[] = 'Los siguientes campos obligatorios no pueden estar vacíos: ' . implode(', ', $campos_faltantes);
            }
        }

        // Validar correo único si se proporcionó
        if (!empty($datos['correo'])) {
            if ($this->existeCorreo($datos['correo'], $id_excluir)) {
                $errores[] = 'El correo electrónico ya está registrado';
            }

            // Validar formato de correo
            if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
                $errores[] = 'El formato del correo electrónico no es válido';
            }
        }

        // Validar documento único si se proporcionaron ambos campos
        if (!empty($datos['tipodocumento']) && !empty($datos['numdocumento'])) {
            if ($this->existeTipoDocumento($datos['tipodocumento'], $datos['numdocumento'], $id_excluir)) {
                $errores[] = 'Ya existe un usuario con este tipo y número de documento';
            }
        }

        // Validar contraseña si se está creando un nuevo usuario o si se proporcionó una nueva contraseña
        if ((!$es_actualizacion && isset($datos['clave'])) || (!empty($datos['clave']))) {
            if (strlen($datos['clave']) < self::CLAVE_MIN_LONGITUD) {
                $errores[] = 'La contraseña debe tener al menos ' . self::CLAVE_MIN_LONGITUD . ' caracteres';
            }
        }

        return $errores;
    }

    /**
     * Obtiene el ID del último usuario insertado
     * 
     * @return int ID del último usuario insertado
     */
    public function getLastInsertId()
    {
        try {
            return $this->conexion->lastInsertId();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    /**
     * Actualiza solo la imagen de un usuario
     * 
     * @param int $id ID del usuario
     * @param string $imagen Nombre del archivo de imagen
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarImagen($id, $imagen)
    {
        try {
            $query = "UPDATE {$this->tabla} SET imagen = :imagen WHERE idusuario = :id";
            $stmt = $this->conexion->prepare($query);

            if ($imagen === null) {
                $stmt->bindValue(':imagen', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':imagen', $imagen, PDO::PARAM_STR);
            }

            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Verifica si la contraseña actual de un usuario es correcta
     * 
     * @param int $id ID del usuario
     * @param string $clave_actual Contraseña actual a verificar
     * @return bool True si la contraseña es correcta, False en caso contrario
     */
    public function verificarContrasenaActual($id, $clave_actual)
    {
        try {
            $query = "SELECT clave FROM {$this->tabla} WHERE idusuario = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $hash_clave = $stmt->fetchColumn();

            return password_verify($clave_actual, $hash_clave);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }
}
