<?php

namespace App\Http\Controllers;

use App\Http\Requests\HojaTrabajoRequest;
use App\Services\HojaTrabajoContableService;
use App\Services\PartidaService;
use App\Services\BitacoraSistemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HojaTrabajoController extends Controller
{
    public function index(HojaTrabajoRequest $request, HojaTrabajoContableService $service, PartidaService $partidas): View
    {
        $hoja = $service->generar(
            $request->validated('fecha_inicio'),
            $request->validated('fecha_fin'),
        );

        return view('hoja-trabajo.index', ['hoja' => $hoja, 'ultimoCierre' => $partidas->ultimoCierre()]);
    }

    public function cerrar(Request $request, PartidaService $partidas, BitacoraSistemaService $bitacora): RedirectResponse
    {
        $datos = $request->validate([
            'fecha_corte' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'confirmar_cierre' => ['accepted'],
        ]);

        $partidas->cerrarHasta($request->user(), $datos['fecha_corte']);
        $bitacora->registrar($request->user(), 'cierre_contable', 'Período contable cerrado',
            'Se registró un cierre contable hasta '.$datos['fecha_corte'].'.', 'cierre_contable', $datos['fecha_corte'], $datos);

        return redirect()->route('hoja-trabajo.index')->with('status', 'Cierre contable registrado.');
    }
}
