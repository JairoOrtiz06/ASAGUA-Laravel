@extends('layouts.app')
@section('title', 'ASAGUA — Borrador de partida')
@section('content')
<div class="topbar"><h2>Borrador de partida</h2><x-volver :destino="route('partidas.index')" :origenes="['partidas.index']" /></div>
<p>{{ $borrador->fecha->format('d/m/Y') }} · {{ $borrador->concepto ?: 'Sin concepto' }}</p>
@include('partidas._acciones-borrador')
<h3>Movimientos</h3>
<div class="table-wrap tabla-contable" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table>
        <thead><tr><th>Cuenta</th><th>Descripción</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th><th>Respaldo específico</th></tr></thead>
        <tbody>
            @forelse($lineas as $linea)
                <tr>
                    <td>{{ $cuentas->get($linea['id_cuenta']) ?? 'Sin cuenta disponible' }}</td>
                    <td>{{ $linea['descripcion'] }}</td><td class="importe-contable">{{ $linea['debe'] }}</td><td class="importe-contable">{{ $linea['haber'] }}</td>
                    <td>{{ $documentos->firstWhere('id_documento', $linea['id_documento'])?->nombre_documento ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin movimientos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<h3>Respaldos</h3>
@forelse($documentos as $documento)
    @include('partidas._documento-guardado')
@empty
    <p>Pendiente de respaldo.</p>
@endforelse
<h3>Historial</h3>
<ul>
    @foreach($borrador->historial as $evento)
        <li>{{ $evento['accion'] }} · {{ $evento['usuario'] }} · {{ $evento['fecha'] }}@if(!empty($evento['campos'])) · {{ implode(', ', $evento['campos']) }}@endif</li>
    @endforeach
</ul>
@include('partidas._scripts')
@endsection
