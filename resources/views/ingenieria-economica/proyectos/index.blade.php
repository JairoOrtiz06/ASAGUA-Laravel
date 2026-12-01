@extends('layouts.ingenieria-economica')

@section('economia-content')
<section aria-labelledby="mis-proyectos">
    <div class="topbar">
        <div>
            <h2 id="mis-proyectos">Mis proyectos</h2>
            <p class="muted">Consulta tus proyectos de inversión y gestiona sus alternativas y escenarios.</p>
        </div>
        <div class="actions">
            <x-volver :destino="route('ingenieria-economica.index')" texto="Volver a Ingeniería Económica" />
            <a class="button" href="{{ route('ingenieria-economica.proyectos.create') }}">Nuevo proyecto</a>
        </div>
    </div>
    <form class="proyectos-busqueda" id="filtro-proyectos" role="search" aria-label="Buscar proyectos" method="GET"
        action="{{ route('ingenieria-economica.proyectos.index') }}">
        <label for="buscar-proyecto">Buscar por nombre</label>
        <input type="search" id="buscar-proyecto" name="buscar" value="{{ $busqueda }}" placeholder="Nombre del proyecto">
    </form>
    <p class="muted" id="estado-busqueda-proyectos" role="status" hidden></p>
    <div id="resultados-proyectos" data-total="{{ $proyectos->total() }}">
        <div class="table-wrap tabla-contable--apilada" tabindex="0" role="region" aria-labelledby="mis-proyectos">
            <table class="proyectos-tabla" aria-labelledby="mis-proyectos">
                <thead>
                    <tr>
                        <th scope="col">Proyecto</th>
                        <th scope="col">Organización</th>
                        <th scope="col">Tipo de decisión</th>
                        <th scope="col">Fecha base</th>
                        <th scope="col">Horizonte</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proyectos as $proyecto)
                        <tr>
                            <th scope="row">{{ $proyecto->nombre }}</th>
                            <td data-label="Organización">{{ $proyecto->organizacion ?? '—' }}</td>
                            <td data-label="Tipo de decisión">{{ $proyecto::TIPOS_DECISION[$proyecto->tipo_decision] }}</td>
                            <td class="proyectos-dato-corto" data-label="Fecha base">{{ $proyecto->fecha_base->format('d/m/Y') }}</td>
                            <td class="proyectos-dato-corto" data-label="Horizonte">{{ $proyecto->horizonte_anios }} {{ $proyecto->horizonte_anios === 1 ? 'año' : 'años' }}</td>
                            <td class="proyectos-dato-corto" data-label="Estado">{{ $proyecto::ESTADOS[$proyecto->estado] }}</td>
                            <td data-label="Acciones">
                                <div class="proyectos-acciones">
                                    <a class="button" href="{{ route('ingenieria-economica.proyectos.show', $proyecto) }}"
                                        aria-label="Ver proyecto {{ $proyecto->nombre }}">Ver proyecto</a>
                                    @can('delete', $proyecto)
                                        <form method="POST" action="{{ route('ingenieria-economica.proyectos.destroy', $proyecto) }}"
                                            onsubmit="return confirm('¿Eliminar este proyecto? Esta acción es permanente y solo se permite si no tiene registros vinculados.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button warning" type="submit" aria-label="Eliminar proyecto {{ $proyecto->nombre }}">Eliminar</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">{{ $busqueda !== '' ? 'No se encontraron proyectos con ese nombre.' : 'Todavía no tienes proyectos registrados.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('ingenieria-economica._paginacion', ['paginas' => $proyectos])
    </div>
</section>
@endsection
