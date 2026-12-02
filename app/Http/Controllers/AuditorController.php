<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFuente;
use App\Models\IngenieriaEconomica\Proyecto;
use App\Models\ObservacionReporte;
use App\Models\Partida;
use App\Models\Reporte;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditorController extends Controller
{
    public function index(Request $request): View
    {
        $partidasCount = Partida::query()->count();
        $documentosCount = DocumentoFuente::query()->count();
        $reportesCount = Reporte::query()->count();
        $observacionesPendientes = ObservacionReporte::query()
            ->where('estado', ObservacionReporte::ESTADO_PENDIENTE)
            ->count();

        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(ObservacionReporte::ESTADOS))],
            'prioridad' => ['nullable', Rule::in(array_keys(ObservacionReporte::PRIORIDADES))],
            'contador' => ['nullable', 'integer', Rule::exists('tblusuarios', 'id_usuario')],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $diferencias = DB::table('tbldetalles_partida')
            ->select('id_partida')
            ->selectRaw('SUM(debe) AS detalles_sum_debe, SUM(haber) AS detalles_sum_haber')
            ->groupBy('id_partida')
            ->havingRaw('ROUND(ABS(SUM(debe) - SUM(haber)), 2) > 0.01');

        $partidasDesbalanceadas = Partida::query()
            ->joinSub($diferencias, 'diferencias', 'diferencias.id_partida', '=', 'tblpartidas.id_partida')
            ->select('tblpartidas.*', 'diferencias.detalles_sum_debe', 'diferencias.detalles_sum_haber')
            ->orderByDesc('tblpartidas.id_partida')
            ->paginate(15, pageName: 'pagina_desbalance')
            ->withQueryString()->fragment('irregularidades');

        $consultaSinSoporte = Partida::query()
            ->select(['id_partida', 'numero_partida', 'fecha', 'concepto', 'id_usuario'])
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('tblpartida_documento')
                    ->whereColumn('tblpartida_documento.id_partida', 'tblpartidas.id_partida');
            })
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('tbldetalles_partida')
                    ->whereColumn('tbldetalles_partida.id_partida', 'tblpartidas.id_partida')
                    ->whereNotNull('tbldetalles_partida.id_documento');
            });
        $partidasSinSoporte = $consultaSinSoporte
            ->orderByDesc('id_partida')
            ->paginate(15, pageName: 'pagina_respaldo')
            ->withQueryString()->fragment('sin-respaldo');

        $documentosObservados = DocumentoFuente::query()
            ->select([
                'id_documento',
                'nombre_documento',
                'tipo_documento',
                'fecha_creacion',
                'mime_verificado',
                'archivo_bytes',
                'archivo_sha256',
            ])
            ->where(function ($query): void {
                $query->whereNull('archivo_sha256')
                    ->orWhere('archivo_sha256', '')
                    ->orWhereNull('mime_verificado')
                    ->orWhereNull('archivo_bytes')
                    ->orWhere('archivo_bytes', '<=', 0);
            })
            ->orderByDesc('id_documento')
            ->paginate(15, pageName: 'pagina_evidencias')
            ->withQueryString()->fragment('evidencias');

        $partidasConReversa = Partida::query()
            ->select([
                'id_partida',
                'numero_partida',
                'fecha',
                'concepto',
                'tipo_ajuste',
                'reversa_de',
                'motivo_reversion',
            ])
            ->where(function ($query): void {
                $query->whereNotNull('reversa_de')
                    ->orWhereNotNull('tipo_ajuste');
            })
            ->orderByDesc('id_partida')
            ->limit(15)
            ->get();

        $proyectosCount = Proyecto::query()->count();
        $proyectosEconomicos = Proyecto::query()
            ->with('usuario')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $observaciones = ObservacionReporte::query()
            ->with(['reporte:id,nombre,estado_revision', 'auditor', 'contador'])
            ->when($filtros['estado'] ?? null, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($filtros['prioridad'] ?? null, fn ($query, $prioridad) => $query->where('prioridad', $prioridad))
            ->when($filtros['contador'] ?? null, fn ($query, $contador) => $query->where('id_contador', $contador))
            ->when($filtros['desde'] ?? null, fn ($query, $desde) => $query->whereDate('fecha_observacion', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($query, $hasta) => $query->whereDate('fecha_observacion', '<=', $hasta))
            ->orderByDesc('id_observacion')
            ->paginate(10, pageName: 'pagina_observaciones')
            ->withQueryString()->fragment('observaciones-recientes');

        $reportesDisponibles = Reporte::query()
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $contadoresDisponibles = User::query()
            ->where('rol', 'Contador')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('auditor.index', [
            'user' => $request->user(),
            'partidasCount' => $partidasCount,
            'documentosCount' => $documentosCount,
            'reportesCount' => $reportesCount,
            'observacionesPendientes' => $observacionesPendientes,
            'partidasDesbalanceadas' => $partidasDesbalanceadas,
            'partidasSinSoporte' => $partidasSinSoporte,
            'documentosObservados' => $documentosObservados,
            'partidasConReversa' => $partidasConReversa,
            'proyectosCount' => $proyectosCount,
            'proyectosEconomicos' => $proyectosEconomicos,
            'observaciones' => $observaciones,
            'filtros' => $filtros,
            'contadoresFiltro' => User::query()->where('rol', 'Contador')
                ->orWhereIn('id_usuario', ObservacionReporte::query()->select('id_contador'))
                ->orderBy('nombre')->get(),
            'reportesDisponibles' => $reportesDisponibles,
            'contadoresDisponibles' => $contadoresDisponibles,
        ]);
    }

    public function storeObservacion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_reporte' => ['required', 'integer', 'exists:reportes,id'],
            'id_contador' => [
                'required',
                'integer',
                Rule::exists('tblusuarios', 'id_usuario')->where('rol', 'Contador'),
            ],
            'prioridad' => ['required', 'string', Rule::in(array_keys(ObservacionReporte::PRIORIDADES))],
            'comentario' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            ObservacionReporte::query()->create([
                'id_reporte' => (int) $validated['id_reporte'],
                'id_auditor' => (int) $request->user()->getKey(),
                'id_contador' => (int) $validated['id_contador'],
                'prioridad' => $validated['prioridad'],
                'estado' => ObservacionReporte::ESTADO_PENDIENTE,
                'comentario' => trim($validated['comentario']),
                'fecha_observacion' => now(),
            ]);

            Reporte::query()
                ->whereKey((int) $validated['id_reporte'])
                ->update(['tiene_observaciones' => true]);
        });

        return redirect()
            ->route('auditoria.index')
            ->with('status', 'Observación de auditoría registrada correctamente.');
    }
}
