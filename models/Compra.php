<?php

/**
 * Modelo Compra
 * 
 * Gestiona las operaciones relacionadas con las compras en la base de datos
 * 
 * @version 1.0
 */

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../services/RangoFechas.php';

class Compra
{
    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conexion;

    /**
     * Tabla de compras en la base de datos
     * @var string
     */
    private $tabla = 'compra';

    /**
     * Tabla de detalles de compra
     * @var string
     */
    private $tablaDetalle = 'detallecompra';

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
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Obtiene todas las compras con información del usuario
     * 
     * @return array Lista de compras
     */
    /**
     * @param string|null $desde Fecha Y-m-d inicial (incluida); null = sin límite
     * @param string|null $hasta Fecha Y-m-d final (incluida); null = sin límite
     */
    public function getAll($desde = null, $hasta = null)
    {
        try {
            [$filtro, $params] = RangoFechas::condicionSql('c', 'estado', 'fechacompra', $desde, $hasta);
            $query = "SELECT c.*, u.nombre as usuario_nombre 
                      FROM {$this->tabla} c
                      JOIN usuarios u ON c.idusuario = u.idusuario
                      WHERE 1 = 1{$filtro}
                      ORDER BY c.idcompra DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Obtiene una compra por su ID con detalles
     * 
     * @param int $id ID de la compra
     * @return array|bool Datos de la compra con detalles o false si no existe
     */
    public function getById($id)
    {
        try {
            // Obtener información básica de la compra
            $query = "SELECT c.*, u.nombre as usuario_nombre 
                      FROM {$this->tabla} c
                      JOIN usuarios u ON c.idusuario = u.idusuario
                      WHERE c.idcompra = :id";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $compra = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$compra) {
                return false;
            }

            // Obtener detalles de la compra
            $queryDetalle = "SELECT dc.*, p.nombre as producto_nombre, p.codigo as producto_codigo
                             FROM {$this->tablaDetalle} dc
                             JOIN producto p ON dc.idproducto = p.idproducto
                             WHERE dc.idcompra = :id";
            $stmtDetalle = $this->conexion->prepare($queryDetalle);
            $stmtDetalle->bindParam(':id', $id, PDO::PARAM_INT);
            $stmtDetalle->execute();
            $detalles = $stmtDetalle->fetchAll(PDO::FETCH_ASSOC);

            $compra['detalles'] = $detalles;

            return $compra;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Obtiene estadísticas de compras del día para los info boxes de index.php
     *
     * @return array ['compras_hoy', 'total_hoy', 'usuario_mas_compro', 'producto_mas_comprado']
     */
    public function getEstadisticas($idusuario = null)
    {
        try {
            // Con $idusuario las cifras se limitan a lo que ese usuario registró
            $filtroSimple = $idusuario ? ' AND idusuario = :idu' : '';
            $filtroAlias = $idusuario ? ' AND c.idusuario = :idu' : '';

            $estadisticas = [
                'compras_hoy' => 0,
                'total_hoy' => 0,
                'usuario_mas_compro' => null,
                'producto_mas_comprado' => null
            ];

            $hoy = date('Y-m-d');

            // Compras hoy (cantidad y monto total)
            $query = "SELECT COUNT(*) as cantidad, SUM(totalcompra) as total
                     FROM {$this->tabla}
                     WHERE fechacompra >= :hoy AND fechacompra < :manana AND estado = 1{$filtroSimple}";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            $estadisticas['compras_hoy'] = $result['cantidad'] ?? 0;
            $estadisticas['total_hoy'] = $result['total'] ?? 0;

            // Usuario que más compró (por monto) hoy
            $query = "SELECT u.idusuario, u.nombre as nombre_usuario,
                     COUNT(c.idcompra) as compras, SUM(c.totalcompra) as total_gastado
                     FROM {$this->tabla} c
                     JOIN usuarios u ON c.idusuario = u.idusuario
                     WHERE c.fechacompra >= :hoy AND c.fechacompra < :manana AND c.estado = 1{$filtroAlias}
                     GROUP BY c.idusuario
                     ORDER BY total_gastado DESC
                     LIMIT 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $estadisticas['usuario_mas_compro'] = $stmt->fetch(PDO::FETCH_ASSOC);

            // Producto más comprado hoy
            $query = "SELECT p.idproducto, p.nombre as producto_nombre,
                     SUM(dc.cantidad) as cantidad_comprada,
                     SUM(dc.cantidad * dc.preciocompra) as total_comprado
                     FROM {$this->tablaDetalle} dc
                     JOIN {$this->tabla} c ON dc.idcompra = c.idcompra
                     JOIN producto p ON dc.idproducto = p.idproducto
                     WHERE c.fechacompra >= :hoy AND c.fechacompra < :manana AND c.estado = 1{$filtroAlias}
                     GROUP BY dc.idproducto
                     ORDER BY cantidad_comprada DESC
                     LIMIT 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->bindValue(':manana', date('Y-m-d', strtotime($hoy . ' +1 day')), PDO::PARAM_STR);
            if ($idusuario) {
                $stmt->bindValue(':idu', (int) $idusuario, PDO::PARAM_INT);
            }
            $stmt->execute();
            $estadisticas['producto_mas_comprado'] = $stmt->fetch(PDO::FETCH_ASSOC);

            return $estadisticas;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return [
                'compras_hoy' => 0,
                'total_hoy' => 0,
                'usuario_mas_compro' => null,
                'producto_mas_comprado' => null
            ];
        }
    }

    /**
     * Crea una nueva compra con sus detalles
     *
     * @param array $datos Datos de la compra y sus detalles
     * @return int|bool ID de la nueva compra o false en caso de error
     */
    public function crear($datos)
    {
        try {
            $this->conexion->beginTransaction();

            // Insertar la cabecera de la compra
            $query = "INSERT INTO {$this->tabla} 
                     (idusuario, fechacompra, observaciones, totalcompra, estado) 
                     VALUES 
                     (:idusuario, :fechacompra, :observaciones, :totalcompra, :estado)";

            $stmt = $this->conexion->prepare($query);

            $stmt->bindParam(':idusuario', $datos['idusuario'], PDO::PARAM_INT);
            $stmt->bindParam(':fechacompra', $datos['fechacompra'], PDO::PARAM_STR);
            $this->bindOptionalParam($stmt, ':observaciones', $datos['observaciones'] ?? null);
            $stmt->bindParam(':totalcompra', $datos['totalcompra'], PDO::PARAM_STR);
            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_INT);

            if (!$stmt->execute()) {
                throw new PDOException("Error al crear la compra");
            }

            $idCompra = $this->conexion->lastInsertId();

            // Insertar los detalles de la compra
            foreach ($datos['detalles'] as $detalle) {
                $activo = $this->conexion->prepare("SELECT estado FROM producto WHERE idproducto = :id");
                $activo->bindValue(':id', (int) $detalle['idproducto'], PDO::PARAM_INT);
                $activo->execute();
                if ((int) $activo->fetchColumn() !== 1) {
                    throw new PDOException("Hay productos inactivos o inexistentes en la compra");
                }

                $queryDetalle = "INSERT INTO {$this->tablaDetalle} 
                                (idcompra, idproducto, cantidad, preciocompra) 
                                VALUES 
                                (:idcompra, :idproducto, :cantidad, :preciocompra)";

                $stmtDetalle = $this->conexion->prepare($queryDetalle);

                $stmtDetalle->bindParam(':idcompra', $idCompra, PDO::PARAM_INT);
                $stmtDetalle->bindParam(':idproducto', $detalle['idproducto'], PDO::PARAM_INT);
                $stmtDetalle->bindParam(':cantidad', $detalle['cantidad'], PDO::PARAM_INT);
                $stmtDetalle->bindParam(':preciocompra', $detalle['preciocompra'], PDO::PARAM_STR);

                if (!$stmtDetalle->execute()) {
                    throw new PDOException("Error al crear el detalle de compra");
                }

                // Actualizar el stock del producto
                $this->actualizarStockProducto($detalle['idproducto'], $detalle['cantidad']);
            }

            $this->conexion->commit();
            return $idCompra;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Actualiza el estado de una compra
     * 
     * @param int $id ID de la compra
     * @param int $estado Nuevo estado (1 = activo, 0 = inactivo)
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarEstado($id, $estado)
    {
        try {
            // Una compra cancelada ya devolvió el stock: reactivarla lo dejaría descuadrado.
            $soloActivas = (int) $estado === 1 ? ' AND estado = 1' : '';
            $query = "UPDATE {$this->tabla} SET estado = :estado WHERE idcompra = :id{$soloActivas}";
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
     * Cancela una compra y revierte el stock de productos
     * 
     * @param int $id ID de la compra
     * @return bool True si se canceló correctamente, False en caso contrario
     */
    public function cancelar($id)
    {
        try {
            $this->conexion->beginTransaction();

            // Bloquea la fila: dos cancelaciones concurrentes restarían el stock dos veces
            $lock = $this->conexion->prepare("SELECT estado FROM {$this->tabla} WHERE idcompra = :id FOR UPDATE");
            $lock->bindParam(':id', $id, PDO::PARAM_INT);
            $lock->execute();

            // Obtener los detalles de la compra
            $compra = $this->getById($id);
            if (!$compra || $compra['estado'] == 0) {
                throw new PDOException("La compra no existe o ya está cancelada");
            }

            // Revertir el stock de cada producto
            foreach ($compra['detalles'] as $detalle) {
                $this->actualizarStockProducto($detalle['idproducto'], -$detalle['cantidad']);
            }

            // Actualizar el estado de la compra (0 = cancelada/inactiva)
            if (!$this->actualizarEstado($id, 0)) {
                throw new PDOException("Error al actualizar el estado de la compra");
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
                // Si parte de la mercadería ya se vendió no alcanza para revertirla.
                $salida = -$cantidad;
                $stmt = $this->conexion->prepare("UPDATE producto SET stock = stock - :cantidad WHERE idproducto = :id AND stock >= :minimo");
                $stmt->bindParam(':cantidad', $salida, PDO::PARAM_INT);
                $stmt->bindParam(':minimo', $salida, PDO::PARAM_INT);
                $stmt->bindParam(':id', $idProducto, PDO::PARAM_INT);
                $stmt->execute();
                $actualizado = $stmt->rowCount() === 1;
            } else {
                $stmt = $this->conexion->prepare("UPDATE producto SET stock = stock + :cantidad WHERE idproducto = :id");
                $stmt->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmt->bindParam(':id', $idProducto, PDO::PARAM_INT);
                $actualizado = $stmt->execute();
            }
        } catch (PDOException $e) {
            throw new PDOException("Error al actualizar el stock del producto: " . $e->getMessage());
        }

        if (!$actualizado) {
            throw new PDOException("No se puede cancelar la compra: parte de la mercadería ya fue vendida");
        }

        return true;
    }

    /**
     * Obtiene las compras por estado
     * 
     * @param int $estado Estado de las compras a buscar (1 = activo, 0 = inactivo)
     * @return array Lista de compras con el estado especificado
     */
    public function getPorEstado($estado)
    {
        try {
            $query = "SELECT c.*, u.nombre as usuario_nombre 
                      FROM {$this->tabla} c
                      JOIN usuarios u ON c.idusuario = u.idusuario
                      WHERE c.estado = :estado
                      ORDER BY c.fechacompra DESC";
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
     * Obtiene las compras de un usuario específico
     * 
     * @param int $idUsuario ID del usuario
     * @return array Lista de compras del usuario
     */
    public function getPorUsuario($idUsuario, $desde = null, $hasta = null)
    {
        try {
            [$filtro, $params] = RangoFechas::condicionSql('c', 'estado', 'fechacompra', $desde, $hasta);
            $query = "SELECT c.*, u.nombre as usuario_nombre 
                      FROM {$this->tabla} c
                      JOIN usuarios u ON c.idusuario = u.idusuario
                      WHERE c.idusuario = :idUsuario{$filtro}
                      ORDER BY c.fechacompra DESC";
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
     * Valida los datos de la compra antes de crear
     * 
     * @param array $datos Datos de la compra
     * @return array Lista de errores encontrados
     */
    public function validarDatos($datos)
    {
        $errores = [];

        // Validar campos obligatorios
        $campos_obligatorios = ['idusuario', 'fechacompra', 'totalcompra'];
        foreach ($campos_obligatorios as $campo) {
            if (empty($datos[$campo])) {
                $errores[] = "El campo {$campo} es obligatorio";
            }
        }

        // Validar detalles de la compra
        if (empty($datos['detalles']) || !is_array($datos['detalles']) || count($datos['detalles']) == 0) {
            $errores[] = "La compra debe tener al menos un producto";
        } else {
            foreach ($datos['detalles'] as $detalle) {
                if (empty($detalle['idproducto'])) {
                    $errores[] = "Todos los productos deben ser válidos";
                }
                if (empty($detalle['cantidad']) || $detalle['cantidad'] <= 0) {
                    $errores[] = "La cantidad debe ser mayor que cero";
                }
                if (empty($detalle['preciocompra']) || $detalle['preciocompra'] < 0) {
                    $errores[] = "Todos los productos deben tener un precio de compra válido";
                }
            }
        }

        return $errores;
    }

    /**
     * Método auxiliar para manejar parámetros opcionales en consultas preparadas
     * 
     * @param PDOStatement $stmt Declaración preparada
     * @param string $param Nombre del parámetro
     * @param mixed $value Valor del parámetro
     * @param int $type Tipo de dato (PDO::PARAM_*)
     */
    private function bindOptionalParam(&$stmt, $param, $value, $type = PDO::PARAM_STR)
    {
        if ($value === null) {
            $stmt->bindValue($param, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam($param, $value, $type);
        }
    }
}
