<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFuente;
use App\Models\ObservacionReporte;
use App\Models\Partida;
use App\Models\Reporte;
use Illuminate\Http\Request;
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

        $observacionesRecientes = ObservacionReporte::query()
            ->with(['reporte', 'auditor', 'contador'])
            ->orderByDesc('id_observacion')
            ->limit(10)
            ->get();

        return view('auditor.index', [
            'user' => $request->user(),
            'partidasCount' => $partidasCount,
            'documentosCount' => $documentosCount,
            'reportesCount' => $reportesCount,
            'observacionesPendientes' => $observacionesPendientes,
            'partidasDesbalanceadas' => $partidasDesbalanceadas,
            'documentosSinHash' => $documentosSinHash,
            'documentosObservados' => $documentosObservados,
            'partidasConReversa' => $partidasConReversa,
            'observacionesRecientes' => $observacionesRecientes,
        ]);
    }
}
