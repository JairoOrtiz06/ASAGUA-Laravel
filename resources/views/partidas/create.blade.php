@extends('layouts.app')
@section('title', 'ASAGUA — Registrar partida')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/asagua-partidas.css').'?v='.filemtime(public_path('css/asagua-partidas.css')) }}">
@endpush
@section('content')
<div class="partida-form-cabecera">
    <div>
        <span class="partida-form-eyebrow">Contabilidad general</span>
        <h2>{{ $borrador ? 'Editar borrador de partida' : 'Registrar partida contable' }}</h2>
        <p>{{ $borrador ? 'Revise y complete la información antes de contabilizar.' : 'Complete la información contable y adjunte los respaldos correspondientes.' }}</p>
    </div>
    <span class="partida-form-estado"><span aria-hidden="true"></span>{{ $borrador ? 'Borrador editable' : 'Nueva partida' }}</span>
</div>
<form method="POST" action="{{ $borrador ? route('partidas.borradores.update', $borrador) : route('partidas.store') }}" enctype="multipart/form-data" data-partida-form data-cierre="{{ $cierre }}">
    @csrf
    @if($borrador)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', count($borrador->historial)) }}">
    @endif
    <input type="hidden" name="clave_operacion" value="{{ old('clave_operacion', $clave) }}">
    <div class="partida-form-columnas">
        <div class="partida-form-captura">
            <section aria-labelledby="partida-datos">
                <h3 id="partida-datos">Datos de la partida</h3>
                <div class="partida-form-datos">
                    <label for="partida-fecha">Fecha</label>
                    <input id="partida-fecha" type="date" name="fecha" value="{{ old('fecha', $borrador?->fecha->toDateString() ?? now()->toDateString()) }}" required>
                    <label for="partida-concepto">Concepto</label>
                    <input id="partida-concepto" name="concepto" value="{{ old('concepto', $borrador?->concepto) }}" maxlength="255" placeholder="Asiento contable">
                </div>
            </section>
            @include('partidas._movimientos', ['movimientos' => old('detalles', $borrador?->datos['detalles'] ?? [[], []]), 'resumenAlPie' => true, 'respaldoPorMovimiento' => false])
        </div>
        <div class="partida-form-documentos">
            @include('partidas._documentos', ['documentosPrevios' => old('documentos', array_map(fn ($id) => ['id_documento' => $id], $borrador?->datos['documento_ids'] ?? [])), 'documentosEnPanel' => true])
        </div>
    </div>
    <div class="actions partida-form-acciones">
        <button type="submit" name="accion" value="borrador" class="button secondary">Guardar borrador</button>
        @unless($borrador)
            <button type="submit" name="accion" value="contabilizar" class="button success">Contabilizar partida</button>
        @endunless
        <x-volver :destino="route('partidas.index')" texto="Cancelar"
            :origenes="['partidas.index', 'panel.contador', 'partidas.borradores.show']" />
    </div>
</form>
@include('partidas._scripts')
@endsection
