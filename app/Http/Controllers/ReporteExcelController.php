<?php

namespace App\Http\Controllers;

use App\Http\Requests\HojaTrabajoRequest;
use App\Http\Requests\LibroRequest;
use App\Services\ArchivoExcel;
use App\Services\HojaTrabajoContableService;
use App\Services\LibroContableService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class ReporteExcelController extends Controller
{
    public function __construct(private readonly LibroContableService $libros, private readonly ArchivoExcel $excel)
    {
    }

    public function diario(LibroRequest $request): Response
    {
        $movimientos = $this->libros->diario($request->validated('fecha_inicio'), $request->validated('fecha_fin'));

        return $this->descargar('libro-diario', $this->filasMovimientos($movimientos));
    }

    public function mayor(LibroRequest $request): Response
    {
        abort_unless($request->filled('cuenta_id'), 422, 'Debe seleccionar una cuenta contable.');
        $mayor = $this->libros->mayor((int) $request->validated('cuenta_id'), $request->validated('fecha_inicio'), $request->validated('fecha_fin'));
        $filas = $this->filasMovimientos($mayor['movimientos']);
        array_unshift($filas, [$mayor['cuenta']->codigo_cuenta, $mayor['cuenta']->nombre_cuenta]);
        $filas[] = ['Saldo', $mayor['naturaleza'], (float) $mayor['saldo']];

        return $this->descargar('libro-mayor', $filas);
    }

    public function comprobacion(LibroRequest $request): Response
    {
        $balance = $this->libros->balanceComprobacion($request->validated('fecha_inicio'), $request->validated('fecha_fin'));
        $filas = [['Código', 'Cuenta', 'Debe', 'Haber', 'Saldo deudor', 'Saldo acreedor']];
        foreach ($balance['cuentas'] as $item) {
            $filas[] = [$item['codigo'], $item['cuenta'], (float) $item['debe'], (float) $item['haber'], (float) $item['saldo_deudor'], (float) $item['saldo_acreedor']];
        }
        $filas[] = ['', 'Total', (float) $balance['total_debe'], (float) $balance['total_haber'], (float) $balance['total_deudor'], (float) $balance['total_acreedor']];

        return $this->descargar('balance-comprobacion', $filas);
    }

    public function general(LibroRequest $request): Response
    {
        $inicio = $request->validated('fecha_inicio');
        $fin = $request->validated('fecha_fin');
        $balance = $this->libros->balanceGeneral($inicio, $fin);
        $filas = [
            ['Desde', $inicio ?? 'Inicio', 'Hasta', $fin ?? 'Sin límite'],
            [$inicio ? 'Saldos de los movimientos del período' : 'Saldos acumulados'],
            ['Sección', 'Código', 'Cuenta', 'Saldo'],
        ];
        foreach ([
            'AC_CORRIENTE' => 'Activo corriente',
            'AC_NO_CORRIENTE' => 'Activo no corriente',
            'PAS_CORRIENTE' => 'Pasivo corriente',
            'PAS_NO_CORRIENTE' => 'Pasivo no corriente',
            'PATRIMONIO' => 'Patrimonio',
        ] as $clave => $nombre) {
            foreach ($balance[$clave] as $item) {
                $filas[] = [$nombre, $item['codigo'], $item['cuenta'], (float) $item['saldo']];
            }
        }
        foreach (['activos' => 'Activos', 'pasivos' => 'Pasivos', 'patrimonio' => 'Patrimonio', 'pasivos_patrimonio' => 'Pasivos y patrimonio'] as $clave => $nombre) {
            $filas[] = ['', '', 'Total '.$nombre, (float) $balance['total_'.$clave]];
        }
        $filas[] = ['Ecuación contable', $balance['ecuacion_ok'] ? 'Cuadra' : 'Presenta diferencias'];

        return $this->descargar('balance-general', $filas);
    }

    public function resultados(LibroRequest $request): Response
    {
        $estado = $this->libros->estadoResultados($request->validated('fecha_inicio'), $request->validated('fecha_fin'));
        $filas = [['Sección', 'Código', 'Cuenta', 'Saldo']];
        foreach (['ingresos' => 'Ingresos', 'gastos' => 'Gastos'] as $clave => $nombre) {
            foreach ($estado[$clave] as $item) {
                $filas[] = [$nombre, $item['codigo'], $item['cuenta'], (float) $item['saldo']];
            }
            $filas[] = ['', '', 'Total '.$nombre, (float) $estado['total_'.$clave]];
        }
        $filas[] = ['', '', $estado['es_utilidad'] ? 'Utilidad neta' : 'Pérdida neta', (float) $estado['utilidad_neta']];

        return $this->descargar('estado-resultados', $filas);
    }

    public function hoja(HojaTrabajoRequest $request, HojaTrabajoContableService $service): Response
    {
        [$hoja, $encabezado, $filas] = $this->datosHoja($request, $service);

        return $this->descargar('hoja-de-trabajo', [
            ['Desde', $hoja['fecha_inicio'] ?? 'Inicio', 'Hasta', $hoja['fecha_fin'] ?? 'Hoy'],
            $encabezado,
            ...$filas,
        ]);
    }

    public function hojaPdf(HojaTrabajoRequest $request, HojaTrabajoContableService $service): Response
    {
        [$hoja, $encabezado, $filas] = $this->datosHoja($request, $service);

        return Pdf::loadView('pdf.hoja-trabajo', compact('hoja', 'encabezado', 'filas'))
            ->setPaper('letter', 'landscape')
            ->download('hoja-de-trabajo.pdf');
    }

    private function datosHoja(HojaTrabajoRequest $request, HojaTrabajoContableService $service): array
    {
        $hoja = $service->generar($request->validated('fecha_inicio'), $request->validated('fecha_fin'));
        $secciones = [
            'saldo_inicial' => 'Saldo inicial',
            'balance_comprobacion' => 'Comprobación',
            'ajustes' => 'Ajustes',
            'balance_ajustado' => 'Balance ajustado',
            'estado_resultados' => 'Resultados',
            'balance_general' => 'Balance al corte',
        ];
        $encabezado = ['Código', 'Cuenta'];
        foreach ($secciones as $nombre) {
            array_push($encabezado, $nombre.' Debe', $nombre.' Haber');
        }
        $filas = [];
        foreach ([...$hoja['filas'], ['codigo' => '', 'cuenta' => 'Totales'] + $hoja['totales']] as $item) {
            $fila = [$item['codigo'], $item['cuenta']];
            foreach (array_keys($secciones) as $clave) {
                array_push($fila, (float) $item[$clave]['debe'], (float) $item[$clave]['haber']);
            }
            $filas[] = $fila;
        }

        return [$hoja, $encabezado, $filas];
    }

    private function filasMovimientos(Collection $movimientos): array
    {
        $filas = [['Fecha', 'Partida', 'Tipo', 'Concepto', 'Código', 'Cuenta', 'Detalle', 'Documento', 'Debe', 'Haber']];
        foreach ($movimientos as $item) {
            $filas[] = [
                $item['fecha'], $item['numero_partida'], $item['tipo_ajuste'] ?? 'Ordinaria',
                $item['concepto_visible'], $item['codigo_cuenta'], $item['nombre_cuenta'], $item['descripcion'],
                $item['id_documento'], (float) $item['debe'], (float) $item['haber'],
            ];
        }
        $filas[] = ['', '', '', '', '', '', '', 'Totales', round($movimientos->sum('debe'), 2), round($movimientos->sum('haber'), 2)];

        return $filas;
    }

    private function descargar(string $nombre, array $filas): Response
    {
        return response($this->excel->generar($filas), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'.xlsx"',
        ]);
    }
}
