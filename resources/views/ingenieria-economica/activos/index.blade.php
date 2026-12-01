@extends('layouts.ingenieria-economica')

@use('App\Services\IngenieriaEconomica\ContextoEvaluacion')

@php
    $origen = request()->query('origen');
    [$rutaRegreso, $textoRegreso, $anclaRegreso] = match ($origen) {
        'evaluacion' => ['evaluaciones.index', 'Volver a la evaluación', '#evaluacion-fiscal'],
        'conceptos' => ['conceptos.index', 'Volver a conceptos', ''],
        default => [null, null, ''],
    };
@endphp

@section('economia-content')
<div class="topbar">
    <div><h2>Activos y depreciación</h2><p class="muted">{{ $proyecto->nombre }}</p></div>
    <div class="actions">
        @if ($rutaRegreso)
            <x-volver :destino="ContextoEvaluacion::enlace($rutaRegreso, $proyecto).$anclaRegreso" :texto="$textoRegreso" />
        @else
            <x-volver :destino="ContextoEvaluacion::enlace('conceptos.index', $proyecto)"
                :origenes="['ingenieria-economica.proyectos.validacion', 'ingenieria-economica.proyectos.informes.index', 'ingenieria-economica.proyectos.informes.show']" />
        @endif
        <a class="button" href="{{ ContextoEvaluacion::enlace('activos.create', $proyecto) }}">Registrar activo</a>
    </div>
</div>
<div class="table-wrap tabla-contable--apilada">
    <table>
        <thead><tr><th>Activo</th><th>Clasificación</th><th>Ámbito</th><th>Vida útil</th><th>Estado</th></tr></thead>
        <tbody>
            @forelse ($activos as $activo)
                <tr>
                    <th scope="row"><a href="{{ ContextoEvaluacion::enlace('activos.show', [$proyecto, $activo]) }}">{{ $activo->nombre }}</a></th>
                    <td data-label="Clasificación">{{ $activo::CLASIFICACIONES[$activo->clasificacion_contable] }}</td>
                    <td data-label="Ámbito">{{ $activo->alternativa?->nombre ?? 'Compartido en el proyecto' }}</td>
                    <td data-label="Vida útil">{{ $activo->vida_indefinida ? 'Indefinida' : ($activo->vida_util_anios ?? '—') }}</td>
                    <td data-label="Estado">{{ $activo::ESTADOS[$activo->estado_activo] }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Aún no hay activos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('ingenieria-economica._paginacion', [
    'paginas' => $rutaRegreso
        ? $activos->appends(['origen' => $origen] + (ContextoEvaluacion::actual()?->consulta() ?? []))
        : $activos,
])
@endsection
