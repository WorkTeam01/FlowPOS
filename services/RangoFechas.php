<?php

/**
 * Rango de fechas de los listados de administración (ventas y compras).
 */
class RangoFechas
{
    /** Días del rango por defecto, contando hoy. */
    const DIAS_DEFECTO = 30;

    /**
     * Resuelve el rango a partir de los parámetros GET. Un valor inválido o un rango
     * invertido cae al rango por defecto, sin error visible para el usuario.
     *
     * @param array $get Parámetros de la petición (`desde`, `hasta`, `todo`)
     * @param DateTimeImmutable|null $ahora Solo para pruebas
     * @return array{desde: ?string, hasta: ?string, todo: bool, defecto: bool} Fechas Y-m-d; null = sin límite
     */
    public static function resolver(array $get, ?DateTimeImmutable $ahora = null)
    {
        $hoy = ($ahora ?? new DateTimeImmutable('today'))->setTime(0, 0);
        $defecto = [
            'desde' => $hoy->modify('-' . (self::DIAS_DEFECTO - 1) . ' days')->format('Y-m-d'),
            'hasta' => $hoy->format('Y-m-d'),
            'todo' => false,
            'defecto' => true,
        ];

        if (!empty($get['todo'])) {
            return ['desde' => null, 'hasta' => null, 'todo' => true, 'defecto' => false];
        }

        $desde = self::fechaValida($get['desde'] ?? null);
        $hasta = self::fechaValida($get['hasta'] ?? null);
        if ($desde === null || $hasta === null || $desde > $hasta) {
            return $defecto;
        }

        return ['desde' => $desde, 'hasta' => $hasta, 'todo' => false, 'defecto' => false];
    }

    /** Texto del rango activo para mostrarlo junto al formulario. */
    public static function descripcion(array $rango)
    {
        if ($rango['todo']) {
            return 'Mostrando todo el historial';
        }
        $fmt = fn($f) => date('d/m/Y', strtotime($f));
        return 'Mostrando del ' . $fmt($rango['desde']) . ' al ' . $fmt($rango['hasta'])
            . ($rango['defecto'] ? ' (últimos ' . self::DIAS_DEFECTO . ' días)' : '');
    }

    /** Devuelve la fecha si es un Y-m-d real (rechaza 2026-02-31), o null. */
    private static function fechaValida($valor)
    {
        if (!is_string($valor)) {
            return null;
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $errores = DateTimeImmutable::getLastErrors();
        if ($fecha === false || ($errores && ($errores['warning_count'] || $errores['error_count']))) {
            return null;
        }
        return $fecha->format('Y-m-d') === $valor ? $valor : null;
    }

    /**
     * Condición SQL sargable sobre una columna datetime. `estado IN (0,1)` es redundante en
     * resultados (el campo solo toma esos valores) pero fija el primer campo del índice
     * (estado, fecha) y permite el rango.
     *
     * @return array{0: string, 1: array} Fragmento AND (o '') y parámetros con nombre
     */
    public static function condicionSql($alias, $columnaEstado, $columnaFecha, $desde, $hasta)
    {
        if ($desde === null && $hasta === null) {
            return ['', []];
        }
        $sql = " AND {$alias}.{$columnaEstado} IN (0, 1)";
        $params = [];
        if ($desde !== null) {
            $sql .= " AND {$alias}.{$columnaFecha} >= :rango_ini";
            $params[':rango_ini'] = $desde;
        }
        if ($hasta !== null) {
            $sql .= " AND {$alias}.{$columnaFecha} < DATE_ADD(:rango_fin, INTERVAL 1 DAY)";
            $params[':rango_fin'] = $hasta;
        }
        return [$sql, $params];
    }
}
