<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;

class HojaTrabajoContableService
{
    public function __construct(private readonly LibroContableService $libros)
    {
    }

    /** @return array<string, mixed> */
    public function generar(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $filas = [];

        foreach ($this->libros->diario($fechaInicio, $fechaFin) as $movimiento) {
            $clave = $movimiento['id_cuenta'];
            $filas[$clave] ??= $this->filaBase(
                (string) $movimiento['codigo_cuenta'],
                (string) $movimiento['nombre_cuenta'],
                (string) $movimiento['tipo_cuenta'],
            );

            $columna = $movimiento['es_ajuste'] ? 'ajustes' : 'balance_comprobacion';
            $filas[$clave][$columna]['debe'] = $filas[$clave][$columna]['debe']->plus(BigDecimal::of((string) $movimiento['debe']));
            $filas[$clave][$columna]['haber'] = $filas[$clave][$columna]['haber']->plus(BigDecimal::of((string) $movimiento['haber']));
        }

        if ($fechaInicio !== null && $fechaInicio !== '') {
            $diaAnterior = Carbon::parse($fechaInicio)->subDay()->toDateString();
            foreach ($this->libros->balanceComprobacion(null, $diaAnterior)['cuentas'] as $saldo) {
                $clave = $saldo['id_cuenta'];
                $filas[$clave] ??= $this->filaBase($saldo['codigo'], $saldo['cuenta'], $saldo['tipo']);
                $filas[$clave]['saldo_inicial'] = [
                    'debe' => BigDecimal::of($saldo['saldo_deudor']),
                    'haber' => BigDecimal::of($saldo['saldo_acreedor']),
                ];
            }
        }

        foreach ($filas as &$fila) {
            $fila['balance_ajustado']['debe'] =
                $fila['saldo_inicial']['debe']->plus($fila['balance_comprobacion']['debe'])->plus($fila['ajustes']['debe']);
            $fila['balance_ajustado']['haber'] =
                $fila['saldo_inicial']['haber']->plus($fila['balance_comprobacion']['haber'])->plus($fila['ajustes']['haber']);
        }
        unset($fila);

        $estado = $this->libros->estadoResultados($fechaInicio, $fechaFin);
        foreach ($estado['ingresos'] as $item) {
            $this->agregarResultado($filas, $item, 'Ingreso', $item['saldo'], false);
        }
        foreach ($estado['gastos'] as $item) {
            $this->agregarResultado($filas, $item, 'Gasto', $item['saldo'], true);
        }

        $balance = $this->libros->balanceGeneral($fechaInicio, $fechaFin);
        foreach (['AC_CORRIENTE', 'AC_NO_CORRIENTE'] as $seccion) {
            foreach ($balance[$seccion] as $item) {
                $this->agregarBalanceGeneral($filas, $item, 'Activo', $item['saldo'], true);
            }
        }
        foreach (['PAS_CORRIENTE', 'PAS_NO_CORRIENTE', 'PATRIMONIO'] as $seccion) {
            foreach ($balance[$seccion] as $item) {
                $this->agregarBalanceGeneral($filas, $item, $seccion === 'PATRIMONIO' ? 'Patrimonio' : 'Pasivo', $item['saldo'], false);
            }
        }

        $filas = array_values($filas);
        usort($filas, static fn (array $a, array $b): int =>
            [$a['codigo'], $a['cuenta']] <=> [$b['codigo'], $b['cuenta']]);

        $this->formatearFilas($filas);

        $totales = [
            'saldo_inicial' => $this->totales($filas, 'saldo_inicial'),
            'balance_comprobacion' => $this->totales($filas, 'balance_comprobacion'),
            'ajustes' => $this->totales($filas, 'ajustes'),
            'balance_ajustado' => $this->totales($filas, 'balance_ajustado'),
            'estado_resultados' => $this->totales($filas, 'estado_resultados'),
            'balance_general' => $this->totales($filas, 'balance_general'),
        ];

        return [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'filas' => $filas,
            'totales' => $totales,
            'utilidad_neta' => $estado['utilidad_neta'],
            'es_utilidad' => $estado['es_utilidad'],
            'balance_comprobacion_cuadra' => $this->cuadra($totales['balance_comprobacion']),
            'ajustes_cuadran' => $this->cuadra($totales['ajustes']),
            'balance_ajustado_cuadra' => $this->cuadra($totales['balance_ajustado']),
            'balance_general_cuadra' => (bool) $balance['ecuacion_ok'],
        ];
    }

    /** @return array<string, mixed> */
    private function filaBase(string $codigo, string $cuenta, string $tipo): array
    {
        return [
            'codigo' => $codigo,
            'cuenta' => $cuenta,
            'tipo' => $tipo,
            'saldo_inicial' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
            'balance_comprobacion' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
            'ajustes' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
            'balance_ajustado' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
            'estado_resultados' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
            'balance_general' => ['debe' => BigDecimal::zero(), 'haber' => BigDecimal::zero()],
        ];
    }

    /** @param array<string, array<string, mixed>> $filas */
    private function agregarResultado(array &$filas, array $cuenta, string $tipo, string $saldo, bool $deudora): void
    {
        $clave = $cuenta['id_cuenta'] ?? 'resultado';
        $filas[$clave] ??= $this->filaBase($cuenta['codigo'], $cuenta['cuenta'], $tipo);

        $importe = BigDecimal::of($saldo);
        if (($deudora && ! $importe->isNegative()) || (! $deudora && $importe->isNegative())) {
            $filas[$clave]['estado_resultados']['debe'] = $filas[$clave]['estado_resultados']['debe']->plus($importe->abs());
        } else {
            $filas[$clave]['estado_resultados']['haber'] = $filas[$clave]['estado_resultados']['haber']->plus($importe->abs());
        }
    }

    /** @param array<string, array<string, mixed>> $filas */
    private function agregarBalanceGeneral(array &$filas, array $cuenta, string $tipo, string $saldo, bool $deudora): void
    {
        $clave = $cuenta['id_cuenta'] ?? 'resultado';
        $filas[$clave] ??= $this->filaBase($cuenta['codigo'], $cuenta['cuenta'], $tipo);

        $importe = BigDecimal::of($saldo);
        if (($deudora && ! $importe->isNegative()) || (! $deudora && $importe->isNegative())) {
            $filas[$clave]['balance_general']['debe'] = $filas[$clave]['balance_general']['debe']->plus($importe->abs());
        } else {
            $filas[$clave]['balance_general']['haber'] = $filas[$clave]['balance_general']['haber']->plus($importe->abs());
        }
    }

    /** @param array<string, array<string, mixed>> $filas */
    /** @param array<int, array<string, mixed>> $filas */
    private function formatearFilas(array &$filas): void
    {
        foreach ($filas as &$fila) {
            foreach (['saldo_inicial', 'balance_comprobacion', 'ajustes', 'balance_ajustado', 'estado_resultados', 'balance_general'] as $seccion) {
                $fila[$seccion]['debe'] = $this->formatear($fila[$seccion]['debe']);
                $fila[$seccion]['haber'] = $this->formatear($fila[$seccion]['haber']);
            }
        }
        unset($fila);
    }

    /** @param array<int, array<string, mixed>> $filas */
    private function totales(array $filas, string $seccion): array
    {
        $debe = $haber = BigDecimal::zero();
        foreach ($filas as $fila) {
            $debe = $debe->plus(BigDecimal::of((string) $fila[$seccion]['debe']));
            $haber = $haber->plus(BigDecimal::of((string) $fila[$seccion]['haber']));
        }

        return ['debe' => $this->formatear($debe), 'haber' => $this->formatear($haber)];
    }

    /** @param array{debe: string, haber: string} $totales */
    private function cuadra(array $totales): bool
    {
        return BigDecimal::of($totales['debe'])->isEqualTo($totales['haber']);
    }

    private function formatear(BigDecimal $importe): string
    {
        return (string) $importe->toScale(2);
    }
}
