<?php

/**
 * Modelo Venta
 * 
 * Gestiona las operaciones relacionadas con las ventas y pagos mixtos en la base de datos
 * 
 * @version 2.0
 */

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../services/RangoFechas.php';

class Venta
{
    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conexion;

    /**
     * Tabla de ventas en la base de datos
     * @var string
     */
    private $tabla = 'venta';

    /**
     * Tabla de detalles de venta
     * @var string
     */
    private $tablaDetalle = 'detalleventa';

    /**
     * Tabla de pagos de venta
     * @var string
     */
    private $tablaPago = 'pagoventa';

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
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizarDatos($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Obtiene todas las ventas con información del cliente y usuario
     * 
     * @return array Lista de ventas
     */
    /**
     * Las últimas ventas, en el mismo orden que getAll(), sin traer toda la tabla
     *
     * @param int $limite
     * @return array
     */
    public function getRecientes($limite)
    {
        try {
            $stmt = $this->conexion->prepare("SELECT v.idventa, v.totalventa, v.fechacreacion
                      FROM {$this->tabla} v
                      JOIN usuarios u ON v.idusuario = u.idusuario
                      ORDER BY v.idventa DESC LIMIT :limite");
            $stmt->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * @param string|null $desde Fecha Y-m-d inicial (incluida); null = sin límite
     * @param string|null $hasta Fecha Y-m-d final (incluida); null = sin límite
     */
    public function getAll($desde = null, $hasta = null)
    {
        try {
            [$filtro, $params] = RangoFechas::condicionSql('v', 'estado', 'fechacreacion', $desde, $hasta);
            $query = "SELECT v.*, 
                      CONCAT(c.nombres, ' ', c.apellidopaterno) as cliente_nombre,
                      u.nombre as usuario_nombre 
                      FROM {$this->tabla} v
                      LEFT JOIN cliente c ON v.idcliente = c.idcliente
                      JOIN usuarios u ON v.idusuario = u.idusuario
                      WHERE 1 = 1{$filtro}
                      ORDER BY v.idventa DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene una venta por su ID con detalles y métodos de pago
     * 
     * @param int $id ID de la venta
     * @return array|bool Datos de la venta con detalles y pagos o false si no existe
     */
    public function getById($id)
    {
        try {
            // Obtener información básica de la venta
            $query = "SELECT v.*, 
                CONCAT(c.nombres, ' ', c.apellidopaterno) as cliente_nombre,
                c.numdocumento as numdocumento_cliente,
                u.nombre as usuario_nombre, 
                u.apellidopaterno as usuario_apellido,
                ua.nombre as anula_nombre,
                ua.apellidopaterno as anula_apellido
                FROM {$this->tabla} v
                LEFT JOIN cliente c ON v.idcliente = c.idcliente
                JOIN usuarios u ON v.idusuario = u.idusuario
                LEFT JOIN usuarios ua ON v.idusuario_anula = ua.idusuario
                WHERE v.idventa = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $venta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$venta) {
                return false;
            }

            // Obtener detalles de la venta (productos)
            $queryDetalle = "SELECT dv.*, p.nombre as producto_nombre, p.codigo as producto_codigo
                            FROM {$this->tablaDetalle} dv
                            JOIN producto p ON dv.idproducto = p.idproducto
                            WHERE dv.idventa = :id";
            $stmtDetalle = $this->conexion->prepare($queryDetalle);
            $stmtDetalle->bindParam(':id', $id, PDO::PARAM_INT);
            $stmtDetalle->execute();
            $detalles = $stmtDetalle->fetchAll(PDO::FETCH_ASSOC);

            // Obtener métodos de pago
            $queryPagos = "SELECT * FROM {$this->tablaPago} 
                            WHERE idventa = :id ORDER BY idpagoventa ASC";
            $stmtPagos = $this->conexion->prepare($queryPagos);
            $stmtPagos->bindParam(':id', $id, PDO::PARAM_INT);
            $stmtPagos->execute();
            $pagos = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);

            // Obtener datos de la empresa
            $queryEmpresa = "SELECT * FROM empresa LIMIT 1";
            $stmtEmpresa = $this->conexion->prepare($queryEmpresa);
            $stmtEmpresa->execute();
            $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);

            // Sucursal guardada en la venta; las anteriores a esa columna usan la actual del vendedor.
            $stmtSucursal = $this->conexion->prepare(
                "SELECT s.nombre as nombre_sucursal FROM sucursal s
                 WHERE s.idsucursal = COALESCE(
                     :idsucursal,
                     (SELECT u.idsucursal FROM usuarios u WHERE u.idusuario = :idusuario)
                 )"
            );
            $stmtSucursal->bindValue(':idsucursal', $venta['idsucursal'] === null ? null : (int) $venta['idsucursal'], $venta['idsucursal'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmtSucursal->bindValue(':idusuario', (int) $venta['idusuario'], PDO::PARAM_INT);
            $stmtSucursal->execute();
            $sucursal = $stmtSucursal->fetch(PDO::FETCH_ASSOC);
            if (!$sucursal) {
                // Vendedor sin sucursal asignada: se conserva la primera como antes.
                $sucursal = $this->conexion->query("SELECT nombre as nombre_sucursal FROM sucursal ORDER BY idsucursal LIMIT 1")
                    ->fetch(PDO::FETCH_ASSOC);
            }

            // Agregar detalles y pagos a la venta
            $venta['detalles'] = $detalles;
            $venta['pagos'] = $pagos;
            $venta['empresa'] = $empresa;
            $venta['sucursal'] = $sucursal;

            return $venta;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Crea una nueva venta con sus detalles y métodos de pago
     * 
     * @param array $datos Datos de la venta, detalles y métodos de pago
     * @return int|bool ID de la nueva venta o false en caso de error
     */
    public function crear($datos)
    {
        try {
            $this->conexion->beginTransaction();

            // Insertar la cabecera de la venta
            $query = "INSERT INTO {$this->tabla} 
                 (idcliente, idusuario, idsucursal, totalventa, observacion, fechacreacion, estado) 
                 VALUES 
                 (:idcliente, :idusuario, (SELECT u.idsucursal FROM usuarios u WHERE u.idusuario = :idusuario_sucursal), :totalventa, :observacion, NOW(), :estado)";

            $stmt = $this->conexion->prepare($query);

            // Variables para bindParam
            $idcliente = $datos['idcliente'];
            $idusuario = $datos['idusuario'];
            $totalventa = $datos['totalventa'];
            $observacion = $datos['observacion'];
            $estado = $datos['estado'];

            $stmt->bindParam(':idcliente', $idcliente, PDO::PARAM_INT);
            $stmt->bindParam(':idusuario', $idusuario, PDO::PARAM_INT);
            // La sucursal queda fijada al vender: el recibo no cambia si el vendedor se muda después.
            $stmt->bindParam(':idusuario_sucursal', $idusuario, PDO::PARAM_INT);
            $stmt->bindParam(':totalventa', $totalventa, PDO::PARAM_STR);
            $stmt->bindParam(':observacion', $observacion, PDO::PARAM_STR);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                throw new PDOException("Error al crear la venta");
            }

            $idVenta = $this->conexion->lastInsertId();

            // Insertar los detalles de la venta (productos)
            foreach ($datos['detalles'] as $detalle) {
                $queryDetalle = "INSERT INTO {$this->tablaDetalle} 
                                (idventa, idproducto, cantidad, precioventa, descuento) 
                                VALUES 
                                (:idventa, :idproducto, :cantidad, :precioventa, :descuento)";

                $stmtDetalle = $this->conexion->prepare($queryDetalle);

                // Variables para bindParam
                $idproducto = $detalle['idproducto'];
                $cantidad = $detalle['cantidad'];
                $precioventa = $detalle['precioventa'];
                $descuento = $detalle['descuento'] ?? 0.00;

                $stmtDetalle->bindParam(':idventa', $idVenta, PDO::PARAM_INT);
                $stmtDetalle->bindParam(':idproducto', $idproducto, PDO::PARAM_INT);
                $stmtDetalle->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmtDetalle->bindParam(':precioventa', $precioventa, PDO::PARAM_STR);
                $stmtDetalle->bindParam(':descuento', $descuento, PDO::PARAM_STR);

                if (!$stmtDetalle->execute()) {
                    throw new PDOException("Error al crear el detalle de venta");
                }

                // Actualizar el stock del producto (reducir)
                $this->actualizarStockProducto($idproducto, -$cantidad);
            }

            // Insertar los métodos de pago
            if (isset($datos['pagos']) && is_array($datos['pagos']) && count($datos['pagos']) > 0) {
                foreach ($datos['pagos'] as $pago) {
                    // Verificar si el monto es mayor que cero antes de insertar
                    $monto = (float)($pago['monto'] ?? 0);
                    if ($monto <= 0) continue; // Omitir pagos con monto cero

                    $queryPago = "INSERT INTO {$this->tablaPago} 
                                 (idventa, metodopago, monto, pagorecibido, cambio, fechacreacion, estado) 
                                 VALUES 
                                 (:idventa, :metodopago, :monto, :pagorecibido, :cambio, NOW(), 1)";

                    $stmtPago = $this->conexion->prepare($queryPago);

                    // Variables para bindParam
                    $metodopago = $pago['metodopago'];
                    $pagorecibido = $pago['pagorecibido'];
                    $cambio = $pago['cambio'];

                    $stmtPago->bindParam(':idventa', $idVenta, PDO::PARAM_INT);
                    $stmtPago->bindParam(':metodopago', $metodopago, PDO::PARAM_STR);
                    $stmtPago->bindParam(':monto', $monto, PDO::PARAM_STR);
                    $stmtPago->bindParam(':pagorecibido', $pagorecibido, PDO::PARAM_STR);
                    $stmtPago->bindParam(':cambio', $cambio, PDO::PARAM_STR);

                    if (!$stmtPago->execute()) {
                        throw new PDOException("Error al registrar el método de pago");
                    }
                }
            } else {
                // Si no hay pagos definidos, lanzar error
                throw new PDOException("No se han definido métodos de pago para la venta");
            }

            $this->conexion->commit();
            return $idVenta;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Actualiza el estado de una venta
     * 
     * @param int $id ID de la venta
     * @param int $estado Nuevo estado (1: activo, 0: anulado)
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarEstado($id, $estado)
    {
        try {
            $query = "UPDATE {$this->tabla} SET estado = :estado, fechaactualizacion = NOW() WHERE idventa = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Anula una venta y revierte el stock de productos
     * 
     * @param int $id ID de la venta
     * @param int $idUsuario Usuario que anula
     * @param string $motivo Motivo de la anulación (se guarda crudo; se escapa al mostrar)
     * @return bool True si se anuló correctamente, False en caso contrario
     */
    public function anular($id, $idUsuario, $motivo)
    {
        try {
            $this->conexion->beginTransaction();

            // Bloquea la fila: dos anulaciones concurrentes revertirían el stock dos veces
            $lock = $this->conexion->prepare("SELECT estado FROM {$this->tabla} WHERE idventa = :id FOR UPDATE");
            $lock->bindParam(':id', $id, PDO::PARAM_INT);
            $lock->execute();

            // Obtener los detalles de la venta
            $venta = $this->getById($id);
            if (!$venta || $venta['estado'] == 0) {
                throw new PDOException("La venta no existe o ya está anulada");
            }

            // Revertir el stock de cada producto
            foreach ($venta['detalles'] as $detalle) {
                $this->actualizarStockProducto($detalle['idproducto'], $detalle['cantidad']);
            }

            // Actualizar el estado de los pagos
            $queryPagos = "UPDATE {$this->tablaPago} SET estado = 0, fechaactualizacion = NOW() WHERE idventa = :id";
            $stmtPagos = $this->conexion->prepare($queryPagos);
            $stmtPagos->bindParam(':id', $id, PDO::PARAM_INT);

            if (!$stmtPagos->execute()) {
                throw new PDOException("Error al anular los pagos");
            }

            // Actualizar el estado de la venta y dejar constancia de quién, cuándo y por qué
            if (!$this->actualizarEstado($id, 0)) {
                throw new PDOException("Error al actualizar el estado de la venta");
            }

            // El bloqueo de fila y el chequeo de estado garantizan que esto solo corre en la anulación efectiva
            $auditoria = $this->conexion->prepare(
                "UPDATE {$this->tabla} SET idusuario_anula = :usuario, fecha_anulacion = NOW(), motivo_anulacion = :motivo
                 WHERE idventa = :id"
            );
            $auditoria->bindValue(':usuario', $idUsuario, PDO::PARAM_INT);
            $auditoria->bindValue(':motivo', $motivo, PDO::PARAM_STR);
            $auditoria->bindValue(':id', $id, PDO::PARAM_INT);
            if (!$auditoria->execute()) {
                throw new PDOException("Error al registrar la anulación");
            }

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Actualiza el stock de un producto
     * 
     * @param int $idProducto ID del producto
     * @param int $cantidad Cantidad a sumar (positivo) o restar (negativo)
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    private function actualizarStockProducto($idProducto, $cantidad)
    {
        try {
            if ($cantidad < 0) {
                // La condición va en el UPDATE: si otra venta se llevó el stock entre la
                // validación y este punto, no se afecta ninguna fila en vez de depender del CHECK.
                $query = "UPDATE producto SET stock = stock - :cantidad WHERE idproducto = :id AND stock >= :minimo";
                $stmt = $this->conexion->prepare($query);
                $salida = -$cantidad;
                $stmt->bindParam(':cantidad', $salida, PDO::PARAM_INT);
                $stmt->bindParam(':minimo', $salida, PDO::PARAM_INT);
                $stmt->bindParam(':id', $idProducto, PDO::PARAM_INT);
                $stmt->execute();
                $actualizado = $stmt->rowCount() === 1;
            } else {
                $query = "UPDATE producto SET stock = stock + :cantidad WHERE idproducto = :id";
                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmt->bindParam(':id', $idProducto, PDO::PARAM_INT);
                $actualizado = $stmt->execute();
            }
        } catch (PDOException $e) {
            throw new PDOException("Error al actualizar el stock del producto: " . $e->getMessage());
        }

        if (!$actualizado) {
            throw new PDOException("Stock insuficiente para completar la venta");
        }

        return true;
    }

    /**
     * Obtiene las ventas por estado
     * 
     * @param int $estado Estado de las ventas a buscar (1: Activo, 0: Inactivo)
     * @return array Lista de ventas con el estado especificado
     */
    public function getPorEstado($estado)
    {
        try {
            $query = "SELECT v.*, 
                      CONCAT(c.nombres, ' ', c.apellidopaterno) as cliente_nombre,
                      u.nombre as usuario_nombre 
                      FROM {$this->tabla} v
                      LEFT JOIN cliente c ON v.idcliente = c.idcliente
                      JOIN usuarios u ON v.idusuario = u.idusuario
                      WHERE v.estado = :estado
                      ORDER BY v.fechacreacion DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene las ventas de un usuario específico
     * 
     * @param int $idUsuario ID del usuario
     * @return array Lista de ventas del usuario
     */
    public function getPorUsuario($idUsuario, $desde = null, $hasta = null)
    {
        try {
            [$filtro, $params] = RangoFechas::condicionSql('v', 'estado', 'fechacreacion', $desde, $hasta);
            $query = "SELECT v.*, 
                      CONCAT(c.nombres, ' ', c.apellidopaterno) as cliente_nombre,
                      u.nombre as usuario_nombre 
                      FROM {$this->tabla} v
                      LEFT JOIN cliente c ON v.idcliente = c.idcliente
                      JOIN usuarios u ON v.idusuario = u.idusuario
                      WHERE v.idusuario = :idUsuario{$filtro}
                      ORDER BY v.fechacreacion DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindValue(':idUsuario', $idUsuario, PDO::PARAM_INT);
            foreach ($params as $nombre => $valor) {
                $stmt->bindValue($nombre, $valor);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene las ventas de un cliente específico
     * 
     * @param int $idCliente ID del cliente
     * @return array Lista de ventas del cliente
     */
    public function getPorCliente($idCliente)
    {
        try {
            $query = "SELECT v.*, 
                      CONCAT(c.nombres, ' ', c.apellidopaterno) as cliente_nombre,
                      u.nombre as usuario_nombre 
                      FROM {$this->tabla} v
                      LEFT JOIN cliente c ON v.idcliente = c.idcliente
                      JOIN usuarios u ON v.idusuario = u.idusuario
                      WHERE v.idcliente = :idCliente
                      ORDER BY v.fechacreacion DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idCliente', $idCliente, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene los métodos de pago de una venta específica
     * 
     * @param int $idVenta ID de la venta
     * @return array Lista de métodos de pago de la venta
     */
    public function getMetodosPago($idVenta)
    {
        try {
            $query = "SELECT * FROM {$this->tablaPago} 
                 WHERE idventa = :idVenta AND estado = 1
                 ORDER BY idpagoventa";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idVenta', $idVenta, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Valida los datos de la venta antes de crear
     * 
     * @param array $datos Datos de la venta
     * @return array Lista de errores encontrados
     */
    public function validarDatos($datos)
    {
        $errores = [];

        // Validar campos obligatorios
        $campos_obligatorios = ['idusuario', 'totalventa'];
        foreach ($campos_obligatorios as $campo) {
            if (!isset($datos[$campo]) || $datos[$campo] === '') {
                $errores[] = "El campo {$campo} es obligatorio";
            }
        }

        // Validar detalles de la venta
        if (empty($datos['detalles']) || !is_array($datos['detalles']) || count($datos['detalles']) == 0) {
            $errores[] = "La venta debe tener al menos un producto";
        } else {
            foreach ($datos['detalles'] as $detalle) {
                if (empty($detalle['idproducto'])) {
                    $errores[] = "Todos los productos deben ser válidos";
                }
                if (empty($detalle['cantidad']) || $detalle['cantidad'] <= 0) {
                    $errores[] = "La cantidad debe ser mayor que cero";
                }
                if (empty($detalle['precioventa']) || $detalle['precioventa'] <= 0) {
                    $errores[] = "Todos los productos deben tener un precio de venta";
                }
                // Un POST directo puede dejar la línea en negativo; el descuento es por unidad
                $descuento = $detalle['descuento'] ?? 0;
                if ($descuento < 0 || $descuento > ($detalle['precioventa'] ?? 0)) {
                    $errores[] = "El descuento no puede ser negativo ni superar el precio unitario";
                }
            }
        }

        // Validar métodos de pago
        if (empty($datos['pagos']) || !is_array($datos['pagos']) || count($datos['pagos']) == 0) {
            $errores[] = "Debe especificar al menos un método de pago";
        } else {
            $totalPagos = 0;
            foreach ($datos['pagos'] as $pago) {
                if (empty($pago['metodopago'])) {
                    $errores[] = "Todos los métodos de pago deben ser válidos";
                }
                if (empty($pago['monto']) || $pago['monto'] <= 0) {
                    $errores[] = "Todos los pagos deben tener un monto mayor que cero";
                } else {
                    $totalPagos += (float)$pago['monto'];
                }

                // Validar que el pago recibido cubra el monto para pagos en efectivo
                if ($pago['metodopago'] == 'efectivo' && (float)$pago['pagorecibido'] < (float)$pago['monto']) {
                    $errores[] = "El pago recibido en efectivo debe ser mayor o igual al monto";
                }
            }

            // Verificar que el total de pagos coincida con el total de la venta
            if (abs($totalPagos - (float)$datos['totalventa']) > 0.01) {
                $errores[] = "El total de los pagos no coincide con el total de la venta";
            }
        }

        return $errores;
    }

    /**
     * Obtiene estadísticas de ventas del día
     * 
     * @return array Estadísticas de ventas (ventas hoy, cliente que más compró, producto más vendido)
     */
    public function getEstadisticas($idusuario = null)
    {
        try {
            // Con $idusuario las cifras se limitan a lo que ese usuario registró
            $filtroSimple = $idusuario ? ' AND idusuario = :idu' : '';
            $filtroAlias = $idusuario ? ' AND v.idusuario = :idu' : '';

            $estadisticas = [
                'ventas_hoy' => 0,
                'total_hoy' => 0,
                'cliente_mas_compro' => null,
                'producto_mas_vendido' => null
            ];

            // Obtener fecha actual
            $hoy = date('Y-m-d');

            // Ventas hoy (cantidad y monto total)
            $query = "SELECT COUNT(*) as cantidad, SUM(totalventa) as total 
                     FROM {$this->tabla} 
                     WHERE fechacreacion >= :hoy AND fechacreacion < :manana AND estado = 1{$filtroSimple}";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            $estadisticas['ventas_hoy'] = $result['cantidad'] ?? 0;
            $estadisticas['total_hoy'] = $result['total'] ?? 0;

            // Cliente que más compró hoy
            $query = "SELECT c.idcliente, CONCAT(c.nombres, ' ', c.apellidopaterno) as nombre_cliente, 
                     COUNT(v.idventa) as compras, SUM(v.totalventa) as total_gastado
                     FROM {$this->tabla} v
                     LEFT JOIN cliente c ON v.idcliente = c.idcliente
                     WHERE v.fechacreacion >= :hoy AND v.fechacreacion < :manana AND v.estado = 1{$filtroAlias}
                     GROUP BY v.idcliente
                     ORDER BY total_gastado DESC
                     LIMIT 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $estadisticas['cliente_mas_compro'] = $stmt->fetch(PDO::FETCH_ASSOC);

            // Producto más vendido hoy
            $query = "SELECT p.idproducto, p.nombre as producto_nombre, 
                     SUM(dv.cantidad) as cantidad_vendida, 
                     SUM(dv.cantidad * dv.precioventa) as total_vendido
                     FROM {$this->tablaDetalle} dv
                     JOIN {$this->tabla} v ON dv.idventa = v.idventa
                     JOIN producto p ON dv.idproducto = p.idproducto
                     WHERE v.fechacreacion >= :hoy AND v.fechacreacion < :manana AND v.estado = 1{$filtroAlias}
                     GROUP BY dv.idproducto
                     ORDER BY cantidad_vendida DESC
                     LIMIT 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $estadisticas['producto_mas_vendido'] = $stmt->fetch(PDO::FETCH_ASSOC);

            return $estadisticas;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [
                'ventas_hoy' => 0,
                'total_hoy' => 0,
                'cliente_mas_compro' => null,
                'producto_mas_vendido' => null
            ];
        }
    }

    /**
     * Obtiene los métodos de pago de varias ventas en una sola consulta,
     * agrupados por idventa (evita N+1 al listar ventas)
     *
     * @param array $idsVenta IDs de venta
     * @return array Mapa idventa => lista de pagos
     */
    public function getMetodosPagoPorVentas(array $idsVenta)
    {
        if (empty($idsVenta)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($idsVenta), '?'));
            $query = "SELECT * FROM {$this->tablaPago}
                     WHERE idventa IN ($placeholders) AND estado = 1
                     ORDER BY idpagoventa";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute(array_values($idsVenta));

            $pagosPorVenta = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $pago) {
                $pagosPorVenta[$pago['idventa']][] = $pago;
            }
            return $pagosPorVenta;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }
}
