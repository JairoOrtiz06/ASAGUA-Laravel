@extends('layouts.app')

@section('title', 'ASAGUA — Centro de Auditoría')
@section('section-name', 'Auditoría')

@section('content')
<div class="topbar">
    <div>
        <h2>Centro de Auditoría y Verificación</h2>
        <p class="muted">Revisión de información contable, evidencias documentales e irregularidades — Auditor: {{ $user->nombre }} {{ $user->apellido }}.</p>
    </div>
    <div class="actions">
        <a class="button secondary" href="{{ route('panel.auditor') }}">← Panel del rol</a>
    </div>
</div>

<div class="panel-grid">
    <div class="panel-link">
        <strong>🧾 Partidas registradas</strong><br>
        <span class="muted">Total en sistema: <strong>{{ $partidasCount }}</strong></span>
    </div>
    <div class="panel-link">
        <strong>📄 Documentos fuente</strong><br>
        <span class="muted">Total registrados: <strong>{{ $documentosCount }}</strong> · Sin hash: <strong>{{ $documentosSinHash }}</strong></span>
    </div>
    <div class="panel-link">
        <strong>🚨 Partidas desbalanceadas</strong><br>
        <span class="muted">Irregularidades detectadas: <strong>{{ $partidasDesbalanceadas->count() }}</strong></span>
    </div>
    <div class="panel-link">
        <strong>🚩 Observaciones pendientes</strong><br>
        <span class="muted">Pendientes: <strong>{{ $observacionesPendientes }}</strong> · Reportes: <strong>{{ $reportesCount }}</strong></span>
    </div>
</div>

<hr style="margin: 1.5rem 0;">

<h3>Detección de irregularidades en partidas contables</h3>
@if($partidasDesbalanceadas->isEmpty())
    <p class="muted">No se detectaron partidas con diferencia entre Debe y Haber en este momento.</p>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Partida</th>
                    <th>Fecha</th>
                    <th>Concepto / Referencia</th>
                    <th>Debe</th>
                    <th>Haber</th>
                    <th>Diferencia</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach($partidasDesbalanceadas as $partida)
                    @php($debe = round((float) ($partida->detalles_sum_debe ?? 0), 2))
                    @php($haber = round((float) ($partida->detalles_sum_haber ?? 0), 2))
                    @php($diff = round(abs($debe - $haber), 2))
                    <tr>
                        <td>#{{ $partida->getKey() }}</td>
                        <td>{{ $partida->fecha ?? '—' }}</td>
                        <td>{{ $partida->concepto ?? $partida->descripcion ?? 'Partida contable' }}</td>
                        <td>{{ number_format($debe, 2) }}</td>
                        <td>{{ number_format($haber, 2) }}</td>
                        <td><strong>{{ number_format($diff, 2) }}</strong></td>
                        <td><a class="button secondary" href="{{ route('partidas.show', $partida) }}">Ver partida</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<hr style="margin: 1.5rem 0;">

<h3>Observaciones y hallazgos recientes</h3>
@if($observacionesRecientes->isEmpty())
    <p class="muted">Aún no hay observaciones registradas sobre reportes.</p>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reporte</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Comentario</th>
                </tr>
            </thead>
            <tbody>
                @foreach($observacionesRecientes as $obs)
                    <tr>
                        <td>#{{ $obs->getKey() }}</td>
                        <td>{{ $obs->reporte->nombre ?? ('Reporte #' . $obs->id_reporte) }}</td>
                        <td>{{ method_exists($obs, 'etiquetaPrioridad') ? $obs->etiquetaPrioridad() : $obs->prioridad }}</td>
                        <td>{{ method_exists($obs, 'etiquetaEstado') ? $obs->etiquetaEstado() : $obs->estado }}</td>
                        <td>{{ $obs->comentario }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
