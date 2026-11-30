<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibroRequest;
use App\Services\LibroContableService;
use App\Services\BitacoraSistemaService;
use Illuminate\View\View;

class EstadoResultadosController extends Controller
{
    public function index(LibroRequest $request, LibroContableService $service, BitacoraSistemaService $bitacora): View
    {
        $estado = $service->estadoResultados(
            $request->validated('fecha_inicio'),
            $request->validated('fecha_fin'),
        );
        $bitacora->registrar($request->user(), 'estado_financiero_generado', 'Estado de resultados consultado',
            'Se generó el estado de resultados para el rango solicitado.', 'estado_resultados', null,
            ['desde' => $request->validated('fecha_inicio'), 'hasta' => $request->validated('fecha_fin'), 'resultado' => $estado['utilidad_neta']]);

        return view('balances.resultados', compact('estado'));
    }
}
