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

        $documentosSinHash = DocumentoFuente::query()
            ->where(function ($query): void {
                $query->whereNull('archivo_sha256')
                    ->orWhere('archivo_sha256', '');
            })
            ->count();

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
            'observacionesRecientes' => $observacionesRecientes,
        ]);
    }
}
