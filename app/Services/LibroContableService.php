<?php

namespace App\Services;

use App\Models\CuentaContable;
use Brick\Math\BigDecimal;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LibroContableService
{
    public function diario(?string $fechaInicio = null, ?string $fechaFin = null): Collection
    {
        $query = $this->movimientosQuery()
            // Ordinary details may not have fecha_creacion. The Python
            // movement query uses the partida date for the accounting books.
            ->selectRaw('p.fecha AS fecha, p.numero_partida, p.concepto, p.tipo_ajuste, p.reversa_de, '
                .'d.id_detalle, d.descripcion, c.id_cuenta, c.codigo_cuenta, '
                .'c.nombre_cuenta, c.tipo_cuenta, d.debe, d.haber, '
                .'d.id_documento, d.fecha_creacion')
            ->orderBy('p.fecha')
            ->orderBy('p.numero_partida')
            ->orderBy('d.id_detalle');

        $this->applyDateFilters($query, $fechaInicio, $fechaFin);

        return $query->get()->map(fn (object $row): array => $this->normalizarMovimiento($row));
    }

    /** @return array{cuenta: CuentaContable|null, movimientos: Collection, total_debe: string, total_haber: string, saldo: string, naturaleza: string} */
    public function mayor(int $cuentaId, ?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $cuenta = CuentaContable::query()->find($cuentaId);
        $query = $this->movimientosQuery()
            ->where('d.id_cuenta', $cuentaId)
            ->selectRaw('p.fecha AS fecha, p.numero_partida, p.concepto, p.tipo_ajuste, p.reversa_de, '
                .'d.id_detalle, d.descripcion, c.id_cuenta, c.codigo_cuenta, '
                .'c.nombre_cuenta, c.tipo_cuenta, d.debe, d.haber, '
                .'d.id_documento, d.fecha_creacion')
            ->orderBy('p.fecha')
            ->orderBy('p.numero_partida')
            ->orderBy('d.id_detalle');

        $this->applyDateFilters($query, $fechaInicio, $fechaFin);
        $movimientos = $query->get()->map(fn (object $row): array => $this->normalizarMovimiento($row));

        $debe = BigDecimal::sum('0', ...$movimientos->pluck('debe')->all());
        $haber = BigDecimal::sum('0', ...$movimientos->pluck('haber')->all());
        $diferencia = $debe->minus($haber);

        return [
            'cuenta' => $cuenta,
            'movimientos' => $movimientos,
            'total_debe' => $this->formatear($debe),
            'total_haber' => $this->formatear($haber),
            'saldo' => $this->formatear($diferencia->abs()),
            'naturaleza' => ! $diferencia->isNegative() ? 'Deudor' : 'Acreedor',
        ];
    }

    public function cuentasParaMayor(): Collection
    {
        return CuentaContable::query()->orderBy('codigo_cuenta')->get();
    }

    /**
     * Agrupa por cuenta y calcula los saldos a partir de los movimientos del
     * diario sin modificar ningún registro.
     *
     * @return array{cuentas: array<int, array<string, mixed>>, total_debe: string, total_haber: string, total_deudor: string, total_acreedor: string}
     */
    public function balanceComprobacion(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $grupos = [];
        foreach ($this->diario($fechaInicio, $fechaFin) as $movimiento) {
            $clave = $movimiento['id_cuenta'];
            $grupos[$clave] ??= [
                'id_cuenta' => $clave,
                'tipo' => $movimiento['tipo_cuenta'],
                'cuenta' => $movimiento['nombre_cuenta'],
                'codigo' => $movimiento['codigo_cuenta'],
                'total_debe' => BigDecimal::zero(),
                'total_haber' => BigDecimal::zero(),
                'conceptos' => [],
            ];
            $grupos[$clave]['total_debe'] = $grupos[$clave]['total_debe']->plus($movimiento['debe']);
            $grupos[$clave]['total_haber'] = $grupos[$clave]['total_haber']->plus($movimiento['haber']);
            if ($movimiento['concepto'] !== '' && ! in_array($movimiento['concepto'], $grupos[$clave]['conceptos'], true)) {
                $grupos[$clave]['conceptos'][] = $movimiento['concepto'];
            }
        }

        usort($grupos, static fn (array $a, array $b): int =>
            [$a['codigo'], $a['cuenta']] <=> [$b['codigo'], $b['cuenta']]);

        $totalDebe = $totalHaber = $totalDeudor = $totalAcreedor = BigDecimal::zero();
        $cuentas = array_map(function (array $grupo) use (&$totalDebe, &$totalHaber, &$totalDeudor, &$totalAcreedor): array {
            $saldo = $grupo['total_debe']->minus($grupo['total_haber']);
            $deudor = BigDecimal::max($saldo, 0);
            $acreedor = BigDecimal::max($saldo->negated(), 0);
            $totalDebe = $totalDebe->plus($grupo['total_debe']);
            $totalHaber = $totalHaber->plus($grupo['total_haber']);
            $totalDeudor = $totalDeudor->plus($deudor);
            $totalAcreedor = $totalAcreedor->plus($acreedor);

            return [
                'id_cuenta' => $grupo['id_cuenta'],
                'tipo' => $grupo['tipo'],
                'cuenta' => $grupo['cuenta'],
                'codigo' => $grupo['codigo'],
                'conceptos' => $grupo['conceptos'],
                'debe' => $this->formatear($grupo['total_debe']),
                'haber' => $this->formatear($grupo['total_haber']),
                'saldo_deudor' => $this->formatear($deudor),
                'saldo_acreedor' => $this->formatear($acreedor),
            ];
        }, $grupos);

        return [
            'cuentas' => $cuentas,
            'total_debe' => $this->formatear($totalDebe),
            'total_haber' => $this->formatear($totalHaber),
            'total_deudor' => $this->formatear($totalDeudor),
            'total_acreedor' => $this->formatear($totalAcreedor),
        ];
    }

    /** @return array<string, mixed> */
    public function balanceGeneral(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $cuentas = CuentaContable::query()->orderBy('codigo_cuenta')->get()->keyBy('id_cuenta');
        $secciones = [
            'AC_CORRIENTE' => [],
            'AC_NO_CORRIENTE' => [],
            'PAS_CORRIENTE' => [],
            'PAS_NO_CORRIENTE' => [],
            'PATRIMONIO' => [],
        ];

        $clasificacion = [];
        $cuentaResultado = null;
        foreach ($cuentas as $id => $cuenta) {
            $tipo = $cuenta->tipo_cuenta;
            if ($tipo === 'Patrimonio' && $cuenta->nivel === 3
                && ($cuenta->codigo_cuenta === '3104'
                    || preg_match('/^resultados? del ejercicio$/iu', trim($cuenta->nombre_cuenta)) === 1)) {
                $cuentaResultado = $cuenta;
            }
            if (! in_array($tipo, ['Activo', 'Pasivo', 'Patrimonio'], true)) {
                continue;
            }

            $mayor = $cuenta;
            $grupo = null;
            $visitados = [];
            for ($actual = $cuenta; $actual && ! isset($visitados[$actual->id_cuenta]); $actual = $cuentas->get($actual->id_cuenta_padre)) {
                $visitados[$actual->id_cuenta] = true;
                if ($actual->nivel === 3) {
                    $mayor = $actual;
                }
                if ($actual->nivel === 2) {
                    $grupo = $actual;
                    break;
                }
            }

            $prefijo = substr($cuenta->codigo_cuenta, 0, 2);
            $nombreGrupo = $grupo?->nombre_cuenta ?? '';
            $noCorriente = preg_match('/\b(no corrientes?|largo plazo)\b/iu', $nombreGrupo) === 1
                || ($grupo?->codigo_cuenta ?? $prefijo) === ($tipo === 'Activo' ? '12' : '22');

            $seccion = match ($tipo) {
                'Activo' => $noCorriente ? 'AC_NO_CORRIENTE' : 'AC_CORRIENTE',
                'Pasivo' => $noCorriente ? 'PAS_NO_CORRIENTE' : 'PAS_CORRIENTE',
                'Patrimonio' => 'PATRIMONIO',
            };
            $clasificacion[$id] = [$seccion, $mayor];
        }

        // El balance refleja los saldos acumulados hasta la fecha de corte.
        $resultado = BigDecimal::zero();
        foreach ($this->diario(null, $fechaFin) as $movimiento) {
            $id = $movimiento['id_cuenta'];
            $neto = BigDecimal::of($movimiento['debe'])->minus($movimiento['haber']);
            if (isset($clasificacion[$id])) {
                [$seccion, $mayor] = $clasificacion[$id];
                $secciones[$seccion][$mayor->id_cuenta] =
                    ($secciones[$seccion][$mayor->id_cuenta] ?? BigDecimal::zero())
                    ->plus($movimiento['tipo_cuenta'] === 'Activo' ? $neto : $neto->negated());
            } elseif (in_array($movimiento['tipo_cuenta'], ['Ingreso', 'Gasto', 'Costo'], true)) {
                $resultado = $resultado->minus($neto);
            }
        }

        if (! $resultado->isZero()) {
            $id = $cuentaResultado?->id_cuenta ?? 'resultado';
            $secciones['PATRIMONIO'][$id] = ($secciones['PATRIMONIO'][$id] ?? BigDecimal::zero())->plus($resultado);
        }

        $balance = [];
        $totales = [];
        foreach ($secciones as $seccion => $saldos) {
            $totales[$seccion] = BigDecimal::sum(0, ...array_values($saldos));
            $balance[$seccion] = [];
            foreach (array_filter($saldos, fn (BigDecimal $saldo) => ! $saldo->isZero()) as $id => $saldo) {
                $cuenta = $cuentas->get($id);
                $balance[$seccion][] = [
                    'id_cuenta' => $cuenta?->id_cuenta,
                    'codigo' => $cuenta?->codigo_cuenta ?? '',
                    'cuenta' => $cuenta?->nombre_cuenta ?? 'Resultados del ejercicio',
                    'saldo' => $this->formatear($saldo),
                ];
            }
            usort($balance[$seccion], static fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));
        }

        $activos = $totales['AC_CORRIENTE']->plus($totales['AC_NO_CORRIENTE']);
        $pasivos = $totales['PAS_CORRIENTE']->plus($totales['PAS_NO_CORRIENTE']);
        $patrimonio = $totales['PATRIMONIO'];

        return $balance + [
            'total_activo_corriente' => $this->formatear($totales['AC_CORRIENTE']),
            'total_activo_no_corriente' => $this->formatear($totales['AC_NO_CORRIENTE']),
            'total_pasivo_corriente' => $this->formatear($totales['PAS_CORRIENTE']),
            'total_pasivo_no_corriente' => $this->formatear($totales['PAS_NO_CORRIENTE']),
            'total_activos' => $this->formatear($activos),
            'total_pasivos' => $this->formatear($pasivos),
            'total_patrimonio' => $this->formatear($patrimonio),
            'total_pasivos_patrimonio' => $this->formatear($pasivos->plus($patrimonio)),
            'ecuacion_ok' => $activos->isEqualTo($pasivos->plus($patrimonio)),
        ];
    }

    /**
     * Reproduces contabilidad.estado_resultados(): ingresos versus cuentas
     * de tipo Gasto, using the same ordinary and adjustment movements as the
     * general journal.
     *
     * @return array{ingresos: array<int, array{id_cuenta: int, codigo: string, cuenta: string, saldo: string}>, gastos: array<int, array{id_cuenta: int, codigo: string, cuenta: string, saldo: string}>, total_ingresos: string, total_gastos: string, utilidad_neta: string, es_utilidad: bool}
     */
    public function estadoResultados(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $agrupadas = [];
        foreach ($this->diario($fechaInicio, $fechaFin) as $movimiento) {
            $cuenta = $movimiento['id_cuenta'];
            $agrupadas[$cuenta] ??= [
                'cuenta' => $movimiento['nombre_cuenta'],
                'codigo' => $movimiento['codigo_cuenta'],
                'tipo' => $movimiento['tipo_cuenta'],
                'total_debe' => BigDecimal::zero(),
                'total_haber' => BigDecimal::zero(),
            ];
            $agrupadas[$cuenta]['total_debe'] = $agrupadas[$cuenta]['total_debe']->plus($movimiento['debe']);
            $agrupadas[$cuenta]['total_haber'] = $agrupadas[$cuenta]['total_haber']->plus($movimiento['haber']);
        }

        $ingresos = [];
        $gastos = [];
        foreach ($agrupadas as $id => $grupo) {
            $cuenta = ['id_cuenta' => $id, 'codigo' => $grupo['codigo'], 'cuenta' => $grupo['cuenta']];
            if ($grupo['tipo'] === 'Ingreso') {
                $saldo = $grupo['total_haber']->minus($grupo['total_debe']);
                if (! $saldo->isZero()) {
                    $ingresos[] = $cuenta + ['saldo' => $this->formatear($saldo)];
                }
            } elseif (in_array($grupo['tipo'], ['Gasto', 'Costo'], true)) {
                $saldo = $grupo['total_debe']->minus($grupo['total_haber']);
                if (! $saldo->isZero()) {
                    $gastos[] = $cuenta + ['saldo' => $this->formatear($saldo)];
                }
            }
        }

        usort($ingresos, static fn (array $a, array $b): int => $a['cuenta'] <=> $b['cuenta']);
        usort($gastos, static fn (array $a, array $b): int => $a['cuenta'] <=> $b['cuenta']);

        $totalIngresos = BigDecimal::sum(0, ...array_column($ingresos, 'saldo'));
        $totalGastos = BigDecimal::sum(0, ...array_column($gastos, 'saldo'));
        $resultado = $totalIngresos->minus($totalGastos);

        return [
            'ingresos' => $ingresos,
            'gastos' => $gastos,
            'total_ingresos' => $this->formatear($totalIngresos),
            'total_gastos' => $this->formatear($totalGastos),
            'utilidad_neta' => $this->formatear($resultado->abs()),
            'es_utilidad' => ! $resultado->isNegative(),
        ];
    }

    private function movimientosQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('tbldetalles_partida AS d')
            ->join('tblpartidas AS p', 'p.id_partida', '=', 'd.id_partida')
            ->join('tblcuentascontables AS c', 'c.id_cuenta', '=', 'd.id_cuenta');
    }

    private function applyDateFilters(\Illuminate\Database\Query\Builder $query, ?string $inicio, ?string $fin): void
    {
        if ($inicio !== null && $inicio !== '') {
            $query->whereDate('p.fecha', '>=', $inicio);
        }
        if ($fin !== null && $fin !== '') {
            $query->whereDate('p.fecha', '<=', $fin);
        }
    }

    /** @return array<string, mixed> */
    private function normalizarMovimiento(object $row): array
    {
        $concepto = (string) ($row->concepto ?? '');
        $esAjuste = $row->tipo_ajuste !== null;

        return [
            'id_detalle' => (int) $row->id_detalle,
            'id_cuenta' => (int) $row->id_cuenta,
            'numero_partida' => (int) $row->numero_partida,
            // A DATE can be returned by SQLite as Y-m-d 00:00:00. Normalize
            // only this output value; ordering and stored data remain intact.
            'fecha' => Carbon::parse((string) $row->fecha)->format('Y-m-d'),
            'fecha_creacion' => $row->fecha_creacion,
            'concepto' => $concepto,
            'concepto_visible' => $esAjuste ? (preg_replace('/^\[AJUSTE:[^\]]+\]\s*/', '', $concepto) ?: $concepto) : $concepto,
            'es_ajuste' => $esAjuste,
            'tipo_ajuste' => $row->tipo_ajuste,
            'reversa_de' => $row->reversa_de,
            'descripcion' => $row->descripcion,
            'codigo_cuenta' => $row->codigo_cuenta,
            'nombre_cuenta' => $row->nombre_cuenta,
            'tipo_cuenta' => $row->tipo_cuenta,
            'debe' => $this->formatear(BigDecimal::of((string) $row->debe)),
            'haber' => $this->formatear(BigDecimal::of((string) $row->haber)),
            'id_documento' => $row->id_documento,
        ];
    }

    private function formatear(BigDecimal $importe): string
    {
        return (string) $importe->toScale(2);
    }
}
