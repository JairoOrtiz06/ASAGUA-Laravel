@extends('layouts.app')
@section('title', 'ASAGUA — Partidas contables')
@section('content')
<div class="topbar">
    <h2>Partidas contables</h2>
    <div class="actions">
        <x-volver :destino="route(auth()->user()->rol === 'Auditor' ? 'panel.auditor' : 'panel.contador')" texto="Volver al panel" />
        @if(auth()->user()->rol === 'Contador')
            <a class="button success" href="{{ route('partidas.create') }}">＋ Registrar partida</a>
        @endif
    </div>
</div>
<form method="GET" action="{{ route('partidas.index') }}" data-partidas-filtros>
    <label>Búsqueda por número de partida o concepto
        <input type="search" name="q" value="{{ request('q') }}" maxlength="255">
    </label>
</form>
<p data-partidas-estado role="status"></p>
<div data-partidas-resultados>
@if($borradores)
    <h3>Mis borradores</h3>
    <div class="table-wrap tabla-contable tabla-contable--apilada partidas-lista-borradores" tabindex="0" role="region" aria-label="Mis borradores de partidas">
        <table>
            <thead><tr><th>Fecha</th><th>Concepto</th><th>Guardado</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th><th>Respaldo</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse($borradores as $borrador)
                    <tr>
                        <td data-label="Fecha">{{ $borrador->fecha->format('d/m/Y') }}</td>
                        <td data-label="Concepto">{{ $borrador->concepto ?: 'Sin concepto' }}</td>
                        <td data-label="Guardado">{{ $borrador->updated_at->format('d/m/Y H:i') }}</td>
                        <td class="importe-contable" data-label="Debe">{{ $borrador->totales['debe'] }}</td>
                        <td class="importe-contable" data-label="Haber">{{ $borrador->totales['haber'] }}</td>
                        <td data-label="Respaldo">{{ $borrador->respaldo_registrado ? 'Verificación registrada' : 'Pendiente' }}</td>
                        <td data-label="Acciones"><div class="partidas-fila-acciones"><a class="button" href="{{ route('partidas.borradores.show', $borrador) }}">Ver</a> @include('partidas._acciones-borrador')</div></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No hay borradores para esta búsqueda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $borradores->links() }}
@endif
@if($partidas)
    <h3>Partidas contabilizadas</h3>
    <div class="table-wrap tabla-contable tabla-contable--partidas tabla-contable--apilada partidas-lista-contabilizadas" tabindex="0" role="region" aria-label="Partidas contabilizadas">
        <table>
            <thead><tr><th>Número</th><th>Fecha</th><th>Concepto</th><th>Responsable</th><th>Registro</th><th>Detalles</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th><th>Estado</th><th>Respaldo</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse($partidas as $partida)
                    <tr>
                        <td data-label="Número">{{ $partida->numero_partida }}</td>
                        <td data-label="Fecha">{{ $partida->fecha->format('d/m/Y') }}</td>
                        <td data-label="Concepto">{{ $partida->concepto }}</td>
                        <td data-label="Responsable">{{ $partida->usuario?->usuario ?? '—' }}</td>
                        <td data-label="Registro">{{ $partida->registrado_en?->format('d/m/Y H:i') ?? 'Histórico' }}</td>
                        <td data-label="Detalles">{{ $partida->detalles_count }}</td>
                        <td class="importe-contable" data-label="Debe">{{ $partida->total_debe ?? '0.00' }}</td>
                        <td class="importe-contable" data-label="Haber">{{ $partida->total_haber ?? '0.00' }}</td>
                        <td data-label="Estado">{{ $partida->reversion_exists ? 'Reversada' : ($partida->reversa_de ? 'Reversión' : 'Contabilizada') }}</td>
                        <td data-label="Respaldo">{{ ($partida->respaldo_partida || $partida->respaldo_detalle) ? 'Verificación registrada' : 'Pendiente' }}</td>
                        <td data-label="Acciones">
                            <div class="partidas-fila-acciones">
                                <a class="button" href="{{ route('partidas.show', $partida) }}">Ver</a>
                                <a href="{{ route('partidas.show', $partida) }}#documentos-partida">Documentos</a>
                                <a href="{{ route('partidas.show', $partida) }}#historial-partida">Historial</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11">No hay partidas para esta búsqueda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $partidas->links() }}
@endif
</div>
<script src="{{ asset('js/partidas-listado.js') }}" defer></script>
@endsection
