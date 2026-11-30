<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFuente;
use App\Models\IngenieriaEconomica\Proyecto;
use App\Models\ObservacionReporte;
use App\Models\Partida;
use App\Models\Reporte;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $partidasDesbalanceadas = Partida::query()
            ->withSum('detalles', 'debe')
            ->withSum('detalles', 'haber')
            ->get()
            ->filter(function (Partida $partida): bool {
                $debe = round((float) ($partida->detalles_sum_debe ?? 0), 2);
                $haber = round((float) ($partida->detalles_sum_haber ?? 0), 2);

                return abs($debe - $haber) > 0.01;
            });

        $partidasSinSoporte = Partida::query()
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
            })
            ->orderByDesc('id_partida')
            ->limit(15)
            ->get();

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
            ->limit(15)
            ->get();

        $documentosSinHash = $documentosObservados->filter(function (DocumentoFuente $doc): bool {
            return empty(trim((string) $doc->archivo_sha256));
        })->count();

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

        $observacionesRecientes = ObservacionReporte::query()
            ->with(['reporte', 'auditor', 'contador'])
            ->orderByDesc('id_observacion')
            ->limit(10)
            ->get();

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
            'documentosSinHash' => $documentosSinHash,
            'documentosObservados' => $documentosObservados,
            'partidasConReversa' => $partidasConReversa,
            'proyectosCount' => $proyectosCount,
            'proyectosEconomicos' => $proyectosEconomicos,
            'observacionesRecientes' => $observacionesRecientes,
            'reportesDisponibles' => $reportesDisponibles,
            'contadoresDisponibles' => $contadoresDisponibles,
        ]);
    }
}
