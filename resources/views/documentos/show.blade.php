@extends('layouts.app')
@section('title', 'ASAGUA — Documento '.$documento->id_documento)
@section('content')
<div class="topbar">
    <h2>{{ $documento->nombre_documento }}</h2>
    <x-volver :destino="route('documentos.index')" :origenes="['documentos.index', 'partidas.show', 'partidas.borradores.show', 'partidas.borradores.edit', 'libros.diario', 'ingenieria-economica.proyectos.activos.show', 'ingenieria-economica.proyectos.conceptos.show']" />
</div>
<div class="form-grid">
    <p><strong>Tipo</strong> {{ $documento->tipo_documento }}</p>
    <p><strong>Fecha</strong> {{ $documento->fecha_creacion?->format('d/m/Y') ?? '—' }}</p>
    <p class="field-full">
        <strong>{{ $partidas->count() > 1 ? 'Partidas asociadas' : 'Partida asociada' }}</strong>
        @forelse($partidas as $partida)
            <a href="{{ route('partidas.show', $partida) }}">#{{ $partida->numero_partida }}</a>@unless($loop->last), @endunless
        @empty
            —
        @endforelse
    </p>
</div>
<div class="actions" style="margin-top:18px">
    @if($documento->archivo !== null)
        @include('partidas._preview', ['previewUrl' => route('documentos.preview', $documento), 'abrirVistaPrevia' => true])
        <a class="button" href="{{ route('documentos.download', $documento) }}">Descargar archivo</a>
    @else
        <span class="muted">Este documento no tiene un archivo adjunto.</span>
    @endif
</div>
@include('partidas._scripts')
@endsection
