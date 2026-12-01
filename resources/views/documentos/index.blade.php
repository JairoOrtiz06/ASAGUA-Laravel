@extends('layouts.app')
@section('title', 'ASAGUA — Documentos fuente')
@section('content')
<div class="topbar">
    <div><h2>Documentos fuente</h2><p class="muted">Documentos binarios y metadatos registrados en ASAGUA.</p></div>
    <x-volver :destino="route(auth()->user()->rol === 'Auditor' ? 'panel.auditor' : 'panel.contador')" texto="Volver al panel" />
</div>
<div class="table-wrap tabla-contable" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table>
        <thead><tr><th>ID</th><th>Nombre</th><th>Tipo</th><th>Fecha</th><th>Número de partida</th><th></th></tr></thead>
        <tbody>
        @forelse($documentos as $documento)
            <tr>
                <td>{{ $documento->id_documento }}</td>
                <td>{{ $documento->nombre_documento }}</td>
                <td>{{ $documento->tipo_documento }}</td>
                <td>{{ $documento->fecha_creacion?->format('d/m/Y') ?? '—' }}</td>
                <td>
                    @forelse($documento->partidas->concat($documento->detalles->pluck('partida')->filter())->unique('id_partida')->sortBy('numero_partida') as $partida)
                        <a href="{{ route('partidas.show', $partida) }}">#{{ $partida->numero_partida }}</a>@unless($loop->last), @endunless
                    @empty
                        —
                    @endforelse
                </td>
                <td><a class="button" href="{{ route('documentos.show', $documento) }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No hay documentos fuente registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $documentos->links() }}</div>
@endsection
