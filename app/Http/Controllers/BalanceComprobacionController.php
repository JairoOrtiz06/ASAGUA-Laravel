<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibroRequest;
use App\Services\LibroContableService;
use App\Services\BitacoraSistemaService;
use Illuminate\View\View;

class BalanceComprobacionController extends Controller
{
    public function index(LibroRequest $request, LibroContableService $service, BitacoraSistemaService $bitacora): View
    {
        $balance = $service->balanceComprobacion(
            $request->validated('fecha_inicio'),
            $request->validated('fecha_fin'),
        );
        $bitacora->registrar($request->user(), 'estado_financiero_generado', 'Balance de comprobación consultado',
            'Se generó el balance de comprobación para el rango solicitado.', 'balance_comprobacion', null,
            ['desde' => $request->validated('fecha_inicio'), 'hasta' => $request->validated('fecha_fin'), 'cuadra' => $balance['cuadra'] ?? null]);

        return view('balances.comprobacion', compact('balance'));
    }
}
