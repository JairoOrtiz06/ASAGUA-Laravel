<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjusteRequest;
use App\Models\CuentaContable;
use App\Models\DocumentoFuente;
use App\Services\PartidaService;
use Illuminate\Support\Str;
use App\Models\Partida;
use App\Services\AjusteService;
use App\Services\BitacoraSistemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AjusteController extends Controller
{
    public function index(): View
    {
        $ajustes = Partida::query()
            ->ajustes()
            ->with('usuario')
            ->withCount('detalles')
            ->orderByDesc('fecha')
            ->orderByDesc('numero_partida')
            ->paginate(20);

        return view('ajustes.index', compact('ajustes'));
    }

    public function create(PartidaService $partidas): View
    {
        $cuentas = CuentaContable::query()
            ->where('estado', true)
            ->where('nivel', 4)->with('padre.padre.padre')->withExists('hijos')
            ->orderBy('codigo_cuenta')->get()->filter(PartidaService::cuentaContabilizable(...));

        return view('ajustes.create', [
            'cuentas' => $cuentas,
            'cierre' => $partidas->ultimoCierre(),
            'clave' => (string) Str::uuid(),
            'documentos' => DocumentoFuente::orderByDesc('id_documento')->get(DocumentoFuente::METADATOS),
            'tiposAjuste' => AjusteService::TIPOS_AJUSTE,
        ]);
    }

    public function store(AjusteRequest $request, AjusteService $service, BitacoraSistemaService $bitacora): RedirectResponse
    {
        $partida = $service->registrar($request->user(), $request->validated());
        $bitacora->registrar($request->user(), 'ajuste_contable', 'Asiento de ajuste registrado',
            'Se registró el ajuste "'.$partida->concepto.'" como partida #'.$partida->numero_partida.'.', 'partida', $partida->id_partida,
            ['tipo' => $partida->tipo_ajuste, 'fecha' => $partida->fecha->toDateString()]);

        return redirect()->route('ajustes.show', $partida)
            ->with('status', "Ajuste registrado en la partida #{$partida->numero_partida}.");
    }

    public function show(Partida $partida): View
    {
        abort_unless($partida->esAjuste(), 404);

        $partida->load(['usuario', 'detalles.cuenta']);
        $totales = $partida->detalles()
            ->selectRaw('COALESCE(SUM(debe), 0) AS debe, COALESCE(SUM(haber), 0) AS haber')
            ->first();

        return view('ajustes.show', compact('partida', 'totales'));
    }
}
