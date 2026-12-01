@extends('layouts.app')
@section('title', 'ASAGUA — Partida '.$partida->numero_partida)
@section('content')
<div class="topbar">
    <div><h2>Partida #{{ $partida->numero_partida }}</h2><p class="muted">{{ $partida->concepto }}</p></div>
    <x-volver :destino="route('partidas.index')" :origenes="['partidas.index', 'auditoria.index', 'documentos.index', 'documentos.show', 'partidas.show', 'ingenieria-economica.proyectos.activos.show', 'ingenieria-economica.proyectos.conceptos.show']" />
</div>
<p><strong>Estado</strong> {{ $partida->reversion ? 'Reversada' : ($partida->reversa_de ? 'Reversión contabilizada' : 'Contabilizada') }}</p>
<p><strong>Identificador</strong> {{ $partida->getKey() }} · <strong>Fecha contable</strong> {{ $partida->fecha->format('d/m/Y') }}
    · <strong>Responsable</strong> {{ $partida->usuario?->usuario ?? '—' }} · <strong>Registro</strong> {{ $partida->registrado_en?->format('d/m/Y H:i') ?? 'Histórico, sin hora registrada' }}</p>
<div class="table-wrap tabla-contable" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table>
        <thead><tr><th>Cuenta</th><th>Descripción</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th></tr></thead>
        <tbody>
            @foreach($partida->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->cuenta?->codigo_cuenta }} — {{ $detalle->cuenta?->nombre_cuenta }}</td>
                    <td>{{ $detalle->descripcion }}</td><td class="importe-contable">{{ $detalle->debe }}</td><td class="importe-contable">{{ $detalle->haber }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="2">Totales</th><td class="importe-contable">{{ $totales->debe }}</td><td class="importe-contable">{{ $totales->haber }}</td></tr></tfoot>
    </table>
</div>
<p><strong>Diferencia</strong> {{ $diferencia }}</p>
<h3 id="documentos-partida">Documentos de la partida</h3>
@php
    $respaldos = $partida->documentos
        ->concat($partida->detalles->pluck('documento')->filter())->unique('id_documento');
@endphp
@if(!$respaldos->contains(fn ($doc) => $doc->archivo_sha256))
    <p>{{ $partida->registrado_en ? 'Respaldo pendiente de verificación.' : 'Partida histórica pendiente de respaldo digital verificado.' }}</p>
@endif
@foreach($respaldos as $documento)
    @include('partidas._documento-guardado')
@endforeach
<h3 id="historial-partida">Historial</h3>
<ul>
    @foreach($partida->historial_borrador ?? [] as $evento)
        <li>{{ $evento['accion'] }} · {{ $evento['usuario'] }} · {{ $evento['fecha'] }}@if(!empty($evento['campos'])) · {{ implode(', ', $evento['campos']) }}@endif</li>
    @endforeach
    @if(!$partida->historial_borrador)
        <li>Registro contable · {{ $partida->usuario?->usuario ?? '—' }} · {{ $partida->registrado_en?->format('d/m/Y H:i') ?? 'Histórico' }}</li>
    @endif
    @foreach($partida->eventos_documentales ?? [] as $evento)
        <li>Respaldo añadido al movimiento {{ $evento['id_detalle'] }} ·
            <a href="{{ route('documentos.show', $evento['id_documento']) }}">{{ $evento['nombre'] }}</a> · {{ $evento['usuario'] }} · {{ $evento['fecha'] }}</li>
    @endforeach
    @if($partida->original)
        <li>Reversión de <a href="{{ route('partidas.show', $partida->original) }}">partida #{{ $partida->original->numero_partida }}</a> · {{ $partida->motivo_reversion }}</li>
    @endif
    @if($partida->reversion)
        <li>Reversada por {{ $partida->reversion->usuario?->usuario }} el {{ $partida->reversion->registrado_en?->format('d/m/Y H:i') }} mediante
            <a href="{{ route('partidas.show', $partida->reversion) }}">partida #{{ $partida->reversion->numero_partida }}</a> · {{ $partida->reversion->motivo_reversion }}</li>
    @endif
</ul>
@include('partidas._scripts')
@endsection
