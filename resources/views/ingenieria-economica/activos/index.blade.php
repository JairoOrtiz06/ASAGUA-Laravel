@extends('layouts.ingenieria-economica')

@use('App\Services\IngenieriaEconomica\ContextoEvaluacion')

@section('economia-content')
<div class="topbar">
    <div><h2>Activos y depreciación</h2><p class="muted">{{ $proyecto->nombre }}</p></div>
    <div class="actions">
        <a class="button button-regresar" href="{{ ContextoEvaluacion::enlace('show', $proyecto) }}"><span class="button-regresar-icono" aria-hidden="true">←</span> Proyecto</a>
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
@include('ingenieria-economica._paginacion', ['paginas' => $activos])
@endsection
