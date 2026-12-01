@extends('layouts.app')
@section('title', 'ASAGUA — Ajuste '.$partida->numero_partida)
@section('content')
<div class="topbar">
    <div><h2>Ajuste #{{ $partida->numero_partida }}</h2><p class="muted">{{ $partida->tipo_ajuste }} — {{ $partida->concepto_ajuste }}</p></div>
    <x-volver :destino="route('ajustes.index')" :origenes="['ajustes.index', 'libros.diario']" />
</div>
<p><strong>Fecha:</strong> {{ $partida->fecha?->format('d/m/Y') }} &nbsp; <strong>Estado:</strong> Contabilizado &nbsp; <strong>Registró:</strong> {{ $partida->usuario?->nombre ?? '—' }}</p>
<div class="table-wrap tabla-contable" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table>
        <thead><tr><th>Cuenta</th><th>Descripción</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th></tr></thead>
        <tbody>
        @foreach($partida->detalles as $detalle)
            <tr>
                <td>{{ $detalle->cuenta?->codigo_cuenta }} — {{ $detalle->cuenta?->nombre_cuenta }}</td>
                <td>{{ $detalle->descripcion }}</td>
                <td class="importe-contable">{{ $detalle->debe }}</td>
                <td class="importe-contable">{{ $detalle->haber }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><th colspan="2">Totales</th><th class="importe-contable">{{ $totales->debe }}</th><th class="importe-contable">{{ $totales->haber }}</th></tr></tfoot>
    </table>
</div>
@endsection
