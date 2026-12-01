@extends('layouts.app')
@section('title', 'ASAGUA — Registrar ajuste')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/asagua-partidas.css').'?v='.filemtime(public_path('css/asagua-partidas.css')) }}">
@endpush
@section('content')
<div class="topbar"><div><h2>Registrar partida de ajuste</h2><p class="muted">El ajuste se identificará en el Libro Diario con el tipo seleccionado.</p></div></div>
<form method="POST" action="{{ route('ajustes.store') }}" enctype="multipart/form-data" data-partida-form data-cierre="{{ $cierre }}">
    @csrf
    <input type="hidden" name="clave_operacion" value="{{ old('clave_operacion', $clave) }}">
    <div class="form-grid">
        <label>Inicio del período
            <input type="date" name="periodo_inicio" value="{{ old('periodo_inicio', now()->startOfYear()->format('Y-m-d')) }}" required>
        </label>
        <label>Fin del período
            <input type="date" name="periodo_fin" value="{{ old('periodo_fin', now()->endOfYear()->format('Y-m-d')) }}" required>
        </label>
        <label>Fecha del ajuste
            <input type="date" name="fecha" value="{{ old('fecha', now()->format('Y-m-d')) }}" required>
        </label>
        <label>Tipo de ajuste
            <select name="tipo" required>
                <option value="">Seleccione un tipo</option>
                @foreach($tiposAjuste as $tipo)
                    <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </label>
        <label class="field-full">Concepto / justificación
            <input type="text" name="concepto" value="{{ old('concepto') }}" maxlength="255" required>
        </label>
    </div>
    @include('partidas._movimientos', ['movimientos' => old('detalles', [[], []])])
    @include('partidas._documentos', ['documentosPrevios' => old('documentos', [[]])])
    <div class="actions">
        <button type="submit" class="button success">Contabilizar ajuste</button>
        <a class="button secondary" href="{{ route('ajustes.index') }}">Cancelar</a>
    </div>
</form>
@include('partidas._scripts')
@endsection
