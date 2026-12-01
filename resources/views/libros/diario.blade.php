@extends('layouts.app')

@section('title', 'ASAGUA — Libro diario')

@section('content')
@php($filtros = request()->only(['fecha_inicio', 'fecha_fin']))
<section class="diario-reporte" aria-labelledby="titulo-diario">
    <header class="diario-cabecera">
        <div>
            <h2 id="titulo-diario">Libro diario</h2>
            <p class="muted">Movimientos ordinarios y de ajuste en orden cronológico.</p>
        </div>
        <x-volver :destino="route(auth()->user()->rol === 'Auditor' ? 'panel.auditor' : 'panel.contador')" texto="Volver al panel" />
        <div class="actions diario-exportar" role="group" aria-label="Exportar libro diario">
            <a class="button secondary" href="{{ route('reportes.libro-diario.ver', $filtros) }}" target="_blank" rel="noopener">Ver PDF</a>
            <a class="button secondary" href="{{ route('reportes.libro-diario.descargar', $filtros) }}">Descargar PDF</a>
            <a class="button secondary" href="{{ route('reportes.libro-diario.excel', $filtros) }}">Descargar Excel</a>
        </div>
    </header>

    <form method="GET" action="{{ route('libros.diario') }}" class="diario-filtros" aria-label="Filtrar movimientos">
        <label>Fecha de inicio<input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}"></label>
        <label>Fecha final<input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}"></label>
        <div class="actions">
            <button type="submit">Consultar</button>
            @if(request()->filled('fecha_inicio') || request()->filled('fecha_fin'))
                <a class="button secondary" href="{{ route('libros.diario') }}">Reiniciar filtro</a>
            @endif
        </div>
    </form>

    <dl class="diario-resumen" aria-label="Totales de la consulta">
        <div><dt>Movimientos</dt><dd>{{ $movimientos->count() }}</dd></div>
        <div><dt>Total Debe</dt><dd>{{ $totalDebe }}</dd></div>
        <div><dt>Total Haber</dt><dd>{{ $totalHaber }}</dd></div>
    </dl>

    <div class="table-wrap diario-tabla tabla-contable" tabindex="0" role="region" aria-label="Movimientos del libro diario">
        <table @class(['diario-con-movimientos' => $movimientos->isNotEmpty()])>
            <thead>
                <tr>
                    <th scope="col">Fecha</th><th scope="col">Partida</th><th scope="col">Cuenta</th>
                    <th scope="col">Concepto / descripción</th><th scope="col" class="diario-importe">Debe</th>
                    <th scope="col" class="diario-importe">Haber</th><th scope="col">Tipo</th><th scope="col">Documento</th>
                </tr>
            </thead>
            <tbody>
            @forelse($movimientos as $movimiento)
                <tr>
                    <td class="diario-fecha">{{ $movimiento['fecha'] }}</td>
                    <td>#{{ $movimiento['numero_partida'] }}</td>
                    <td><span class="diario-codigo">{{ $movimiento['codigo_cuenta'] }}</span>{{ $movimiento['nombre_cuenta'] }}</td>
                    <td>
                        <strong>{{ $movimiento['concepto_visible'] }}</strong>
                        @if($movimiento['descripcion'])<span class="diario-descripcion muted">{{ $movimiento['descripcion'] }}</span>@endif
                    </td>
                    <td class="diario-importe">{{ $movimiento['debe'] }}</td>
                    <td class="diario-importe">{{ $movimiento['haber'] }}</td>
                    <td>{{ $movimiento['es_ajuste'] ? 'Ajuste: '.$movimiento['tipo_ajuste'] : 'Ordinaria' }}</td>
                    <td>
                        @if($movimiento['id_documento'])
                            <a href="{{ route('documentos.show', $movimiento['id_documento']) }}">Ver documento</a>
                        @else
                            <span class="muted">Sin documento</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="diario-vacio muted">No hay movimientos para el filtro seleccionado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
