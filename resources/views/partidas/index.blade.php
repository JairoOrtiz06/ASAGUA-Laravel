@extends('layouts.app')
@section('title', 'ASAGUA — Partidas contables')
@section('content')
<div class="topbar">
    <h2>Partidas contables</h2>
    @if(auth()->user()->rol === 'Contador')
        <a class="button success" href="{{ route('partidas.create') }}">＋ Registrar partida</a>
    @endif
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
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Concepto</th><th>Guardado</th><th>Debe</th><th>Haber</th><th>Respaldo</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse($borradores as $borrador)
                    <tr>
                        <td>{{ $borrador->fecha->format('d/m/Y') }}</td><td>{{ $borrador->concepto ?: 'Sin concepto' }}</td>
                        <td>{{ $borrador->updated_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $borrador->totales['debe'] }}</td><td>{{ $borrador->totales['haber'] }}</td>
                        <td>{{ $borrador->respaldo_registrado ? 'Verificación registrada' : 'Pendiente' }}</td>
                        <td><a class="button" href="{{ route('partidas.borradores.show', $borrador) }}">Ver</a> @include('partidas._acciones-borrador')</td>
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
    <div class="table-wrap">
        <table>
            <thead><tr><th>Número</th><th>Fecha</th><th>Concepto</th><th>Responsable</th><th>Registro</th><th>Detalles</th><th>Debe</th><th>Haber</th><th>Estado</th><th>Respaldo</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse($partidas as $partida)
                    <tr>
                        <td>{{ $partida->numero_partida }}</td><td>{{ $partida->fecha->format('d/m/Y') }}</td><td>{{ $partida->concepto }}</td>
                        <td>{{ $partida->usuario?->usuario ?? '—' }}</td><td>{{ $partida->registrado_en?->format('d/m/Y H:i') ?? 'Histórico' }}</td>
                        <td>{{ $partida->detalles_count }}</td><td>{{ $partida->total_debe ?? '0.00' }}</td><td>{{ $partida->total_haber ?? '0.00' }}</td>
                        <td>{{ $partida->reversion_exists ? 'Reversada' : ($partida->reversa_de ? 'Reversión' : 'Contabilizada') }}</td>
                        <td>{{ ($partida->respaldo_partida || $partida->respaldo_detalle) ? 'Verificación registrada' : 'Pendiente' }}</td>
                        <td>
                            <a class="button" href="{{ route('partidas.show', $partida) }}">Ver</a>
                            <a href="{{ route('partidas.show', $partida) }}#documentos-partida">Documentos</a>
                            <a href="{{ route('partidas.show', $partida) }}#historial-partida">Historial</a>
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
