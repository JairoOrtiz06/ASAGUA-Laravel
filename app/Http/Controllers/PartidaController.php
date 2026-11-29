<?php

namespace App\Http\Controllers;

use App\Http\Requests\PartidaRequest;
use App\Models\BorradorPartida;
use App\Models\CuentaContable;
use App\Models\DocumentoFuente;
use App\Models\Partida;
use App\Services\PartidaService;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PartidaController extends Controller
{
    public function index(Request $request, PartidaService $service): View
    {
        $contador = $request->user()->rol === 'Contador';
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $verificados = static fn (Builder $query) => $query->whereNotNull('archivo_sha256');
        $partidas = Partida::query()->with('usuario')->withCount('detalles')
            ->withExists(['reversion', 'documentos as respaldo_partida' => $verificados,
                'detalles as respaldo_detalle' => fn (Builder $q) => $q->whereHas('documento', $verificados)])
            ->withSum('detalles as total_debe', 'debe')->withSum('detalles as total_haber', 'haber');
        $borradores = BorradorPartida::query()->where('id_usuario', $request->user()->getKey());

        if (($buscar = $filtros['q'] ?? null) !== null) {
            $patron = '%'.mb_strtolower($buscar).'%';
            $partidas->where(function (Builder $q) use ($patron, $buscar): void {
                $q->whereRaw('LOWER(concepto) LIKE ?', [$patron]);
                if (ctype_digit($buscar) && strlen(ltrim($buscar, '0')) <= 10 && (int) $buscar <= 2147483647) {
                    $q->orWhere('numero_partida', (int) $buscar);
                }
            });
            $borradores->whereRaw('LOWER(concepto) LIKE ?', [$patron]);
        }
        return view('partidas.index', [
            'partidas' => $partidas->orderByDesc('fecha')->orderByDesc('numero_partida')->paginate(20)->appends($filtros),
            'borradores' => $contador
                ? $borradores->latest('updated_at')->paginate(10, pageName: 'borradores')->appends($filtros)
                    ->through(fn (BorradorPartida $borrador) => $borrador->setAttribute('totales', [
                        'debe' => (string) BigDecimal::sum(0, ...array_column($borrador->datos['detalles'], 'debe'))->toScale(2),
                        'haber' => (string) BigDecimal::sum(0, ...array_column($borrador->datos['detalles'], 'haber'))->toScale(2),
                    ])) : null,
            'cierre' => $service->ultimoCierre(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario();
    }

    public function store(PartidaRequest $request, PartidaService $service): RedirectResponse
    {
        $datos = $this->datosPartida($request);
        $partida = ($datos['accion'] ?? '') === 'borrador'
            ? $service->guardarBorrador($request->user(), $datos)
            : $service->registrar($request->user(), $datos);

        return $this->resultado($partida);
    }

    public function edit(Request $request, BorradorPartida $borrador, PartidaService $service): View
    {
        $service->autorizarBorrador($request->user(), $borrador);
        abort_if($service->ultimoCierre() >= $borrador->fecha->toDateString(), 403);

        return $this->formulario($borrador);
    }

    public function showDraft(Request $request, BorradorPartida $borrador, PartidaService $service): View
    {
        $service->autorizarBorrador($request->user(), $borrador);
        $datos = $borrador->datos;
        $lineas = collect($datos['detalles']);
        $ids = array_merge($datos['documento_ids'], $lineas->pluck('id_documento')->filter()->all());

        return view('partidas.borrador', [
            'borrador' => $borrador,
            'lineas' => $lineas,
            'cuentas' => CuentaContable::whereIn('id_cuenta', $lineas->pluck('id_cuenta')->filter())->pluck('nombre_cuenta', 'id_cuenta'),
            'documentos' => DocumentoFuente::whereIn('id_documento', $ids)->get(DocumentoFuente::METADATOS),
            'cierre' => $service->ultimoCierre(),
        ]);
    }

    public function update(PartidaRequest $request, string $borrador, PartidaService $service): RedirectResponse
    {
        return $this->resultado($service->guardarBorrador($request->user(), $this->datosPartida($request), $borrador));
    }

    public function postDraft(Request $request, string $borrador, PartidaService $service): RedirectResponse
    {
        return $this->resultado($service->contabilizarBorrador($request->user(), $borrador));
    }

    public function destroy(Request $request, string $borrador, PartidaService $service): RedirectResponse
    {
        $service->eliminarBorrador($request->user(), $borrador);

        return redirect()->route('partidas.index')->with('status', 'Borrador eliminado.');
    }

    public function reverse(Request $request, Partida $partida, PartidaService $service): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'motivo' => ['required', 'string', 'max:1000'],
        ] + PartidaRequest::reglasDocumentos('documentos.*'));

        return $this->resultado($service->reversar($request->user(), $partida, $datos));
    }

    public function show(Partida $partida): View
    {
        $metadatos = fn ($q) => $q->select(array_map(fn ($campo) => 'tbldocumentos_fuente.'.$campo, DocumentoFuente::METADATOS));
        $partida->load(['usuario', 'detalles.cuenta', 'detalles.documento' => $metadatos,
            'documentos' => $metadatos, 'original', 'reversion.usuario']);
        $totales = $partida->detalles()->selectRaw('COALESCE(SUM(debe), 0) AS debe, COALESCE(SUM(haber), 0) AS haber')->first();

        return view('partidas.show', [
            'partida' => $partida,
            'totales' => $totales,
            'diferencia' => (string) BigDecimal::of((string) $totales->debe)->minus((string) $totales->haber)->abs()->toScale(2),
        ]);
    }

    private function datosPartida(PartidaRequest $request): array
    {
        $datos = $request->validated();

        foreach ($datos['documentos'] ?? [] as $indice => $documento) {
            if (($documento['modo_documento'] ?? null) === 'nuevo') {
                $nuevo = $documento['documento_nuevo'];
                $nuevo['fecha_creacion'] = $datos['fecha'];
                unset($nuevo['descripcion']);
                $datos['documentos'][$indice]['documento_nuevo'] = $nuevo;
            }
        }

        return $datos;
    }

    private function formulario(?BorradorPartida $borrador = null): View
    {
        return view('partidas.create', [
            'borrador' => $borrador,
            'cierre' => app(PartidaService::class)->ultimoCierre(),
            'clave' => $borrador?->getKey() ?? (string) Str::uuid(),
            'cuentas' => CuentaContable::where('estado', true)->where('nivel', 4)
                ->with('padre.padre.padre')->withExists('hijos')->orderBy('codigo_cuenta')->get()
                ->filter(PartidaService::cuentaContabilizable(...)),
            'documentos' => $this->documentos(),
        ]);
    }

    private function documentos()
    {
        return DocumentoFuente::query()->orderByDesc('id_documento')->get(DocumentoFuente::METADATOS);
    }

    private function resultado(BorradorPartida|Partida $partida): RedirectResponse
    {
        return $partida instanceof BorradorPartida
            ? redirect()->route('partidas.borradores.show', $partida)->with('status', 'Borrador guardado.')
            : redirect()->route('partidas.show', $partida)->with('status', "Partida #{$partida->numero_partida} registrada correctamente.");
    }
}
