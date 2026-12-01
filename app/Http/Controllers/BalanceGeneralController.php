<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibroRequest;
use App\Services\LibroContableService;
use App\Services\BitacoraSistemaService;
use Illuminate\View\View;

class BalanceGeneralController extends Controller
{
    public function index(LibroRequest $request, LibroContableService $service, BitacoraSistemaService $bitacora): View
    {
        $balance = $service->balanceGeneral(
            $request->validated('fecha_inicio'),
            $request->validated('fecha_fin'),
        );
        $bitacora->registrar($request->user(), 'estado_financiero_generado', 'Balance general consultado',
            'Se generó el balance general para el rango solicitado.', 'balance_general', null,
            ['desde' => $request->validated('fecha_inicio'), 'hasta' => $request->validated('fecha_fin'), 'ecuacion_cuadra' => $balance['ecuacion_ok']]);

        return view('balances.general', compact('balance'));
    }
}
