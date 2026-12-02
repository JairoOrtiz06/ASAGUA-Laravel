@extends('layouts.app')

@section('title', 'ASAGUA — Centro de Auditoría')
@section('section-name', 'Auditoría')

@push('styles')
<style>
    .auditoria-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }

    .auditoria-header .actions .button {
        white-space: nowrap;
        flex-shrink: 0;
    }

    .auditoria-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 0.9rem;
        margin: 1.1rem 0 1.4rem;
    }

    .auditoria-card {
        border: 1px solid #d7e2ec;
        border-radius: 10px;
        padding: 0.95rem 1.05rem;
        background: #f8fbfd;
    }

    .auditoria-card__label {
        display: block;
        font-size: 0.85rem;
        color: #4b6278;
        font-weight: 600;
        margin-bottom: 0.35rem;
    }

    .auditoria-card__value {
        display: block;
        font-size: 1.45rem;
        font-weight: 700;
        color: #0c3767;
        line-height: 1.2;
        margin-bottom: 0.25rem;
    }

    .auditoria-card__meta {
        font-size: 0.82rem;
        color: #5b7288;
    }

    .auditoria-section {
        margin-top: 1.4rem;
        padding-top: 1.1rem;
        border-top: 1px solid #e2e8f0;
    }

    .auditoria-section h3 {
        margin: 0 0 0.65rem;
        font-size: 1.05rem;
        color: #0c3767;
    }

    .auditoria-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 0.9rem;
        margin-bottom: 0.9rem;
    }

    .auditoria-field label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #1e3a5f;
        margin-bottom: 0.3rem;
    }

    .auditoria-field select,
    .auditoria-field textarea {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.55rem 0.7rem;
        font-family: inherit;
        font-size: 0.92rem;
        background: #ffffff;
        color: #0f172a;
    }

    .auditoria-card {
        color: inherit;
        text-decoration: none;
        min-width: 0;
    }

    .auditoria-card:hover, .auditoria-card:focus-visible {
        border-color: #84b3d6;
        background: #eef6fc;
    }

    .auditoria-card--atencion { border-inline-start: 4px solid #a95616; }
    .auditoria-estado { color: #844013; font-weight: 650; }
    .auditoria-section { scroll-margin-top: 1rem; }
    .auditoria-section summary { cursor: pointer; color: var(--navy); padding-block: .65rem; }
    .auditoria-section summary h3 { display: inline; }
    .auditoria-section[open] summary { margin-bottom: .5rem; }
    .auditoria-section .button { white-space: nowrap; }

    @media (max-width: 680px) {
        .auditoria-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
        .auditoria-card { padding: .7rem; }
        .auditoria-form-grid { grid-template-columns: minmax(0, 1fr); }
        .auditoria-field select, .auditoria-field textarea { font-size: 16px; }
        .auditoria-section .button { padding-inline: 8px; }
    }
    .auditoria-filtros { padding: 1rem; border: 1px solid var(--line); border-radius: 10px; background: #f5f9fc; }
    .auditoria-paginacion { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; margin-top: .8rem; }
    .auditoria-observacion { border: 1px solid var(--line); border-radius: 10px; margin-block: .55rem; overflow: hidden; }
    .auditoria-observacion summary { display: flex; align-items: center; flex-wrap: wrap; gap: .55rem; padding: .8rem; background: #f7fafc; }
    .auditoria-observacion summary > :first-child { flex: 1 1 13rem; min-width: 0; }
    .auditoria-observacion summary small { display: block; color: #526a80; margin-top: .2rem; }
    .auditoria-etiqueta { padding: .24rem .5rem; border-radius: 6px; background: #e8f0f7; color: #244a69; font-size: .76rem; }
    .auditoria-etiqueta-alta { background: #fff0de; color: #844013; }
    .auditoria-ver-detalle { font-weight: 650; font-size: .82rem; }
    .auditoria-observacion:not([open]) .auditoria-ver-detalle span:last-child,
    .auditoria-observacion[open] .auditoria-ver-detalle span:first-child { display: none; }
    .auditoria-observacion-cuerpo { padding: .9rem; }
    .auditoria-observacion-cuerpo :is(h4, p, ul) { margin-block: .4rem .65rem; }
    .auditoria-observacion-cuerpo p { white-space: pre-wrap; }
    .auditoria-datos { display: flex; flex-wrap: wrap; gap: .8rem 1.6rem; margin: 0 0 .9rem; }
    .auditoria-datos dt { font-weight: 650; font-size: .82rem; }
    .auditoria-datos dd { margin: .2rem 0 0; }
    .auditoria-celda-nombre { display: none; }
    .auditoria-tabla tbody tr:hover { background: #f1f7fb; }

    @media (max-width: 680px) {
        .auditoria-tabla-contenedor { border: 0; overflow: visible; }
        .auditoria-tabla, .auditoria-tabla tbody { display: block; }
        .auditoria-tabla thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .auditoria-tabla tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 12px;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: white;
        }
        .auditoria-tabla tbody tr + tr { margin-top: 8px; }
        .asagua-app .auditoria-tabla td {
            display: block;
            min-width: 0;
            padding: 0;
            border: 0;
            overflow-wrap: anywhere;
        }
        .auditoria-tabla :is(.auditoria-celda-ancha, .auditoria-celda-accion) { grid-column: 1 / -1; }
        .auditoria-celda-nombre {
            display: block;
            margin-bottom: 3px;
            color: #496782;
            font-size: .73rem;
            font-weight: 650;
        }
        .auditoria-celda-accion .auditoria-celda-nombre { display: none; }
        .asagua-app .auditoria-tabla .button { min-height: 44px; padding-inline: 12px; }
    }
</style>
@endpush

@section('content')
<div class="auditoria-header">
    <div>
        <h2>Centro de Auditoría y Verificación</h2>
    </div>
    <div class="actions">
        <a class="button" href="#registrar-observacion">Registrar observación</a>
        <a class="button secondary" href="{{ route('panel.auditor') }}">Panel del Auditor</a>
    </div>
</div>

<nav class="auditoria-grid" aria-label="Indicadores de auditoría">
    <a href="#irregularidades" @class(['auditoria-card', 'auditoria-card--atencion' => $partidasDesbalanceadas->total() > 0])>
        <span class="auditoria-card__label">Partidas desbalanceadas</span>
        <span class="auditoria-card__value">{{ $partidasDesbalanceadas->total() }}</span>
        <span class="auditoria-card__meta">{{ $partidasDesbalanceadas->total() > 0 ? 'Requieren revisión' : 'Sin diferencias detectadas' }}</span>
    </a>
    <a href="#sin-respaldo" @class(['auditoria-card', 'auditoria-card--atencion' => $partidasSinSoporte->total() > 0])>
        <span class="auditoria-card__label">Partidas sin respaldo</span>
        <span class="auditoria-card__value">{{ $partidasSinSoporte->total() }}</span>
        <span class="auditoria-card__meta">De {{ $partidasCount }} partidas registradas</span>
    </a>
    <a class="auditoria-card" href="#evidencias">
        <span class="auditoria-card__label">Documentos fuente</span>
        <span class="auditoria-card__value">{{ $documentosCount }}</span>
        <span class="auditoria-card__meta">Revisar evidencias</span>
    </a>
    <a class="auditoria-card" href="{{ route('auditoria.index', ['estado' => \App\Models\ObservacionReporte::ESTADO_PENDIENTE]) }}#observaciones-recientes">
        <span class="auditoria-card__label">Observaciones pendientes</span>
        <span class="auditoria-card__value">{{ $observacionesPendientes }}</span>
        <span class="auditoria-card__meta">{{ $reportesCount }} reportes registrados</span>
    </a>
</nav>

<div class="auditoria-section" id="irregularidades">
    <h3>Detección de irregularidades en partidas contables</h3>
    @if($partidasDesbalanceadas->isEmpty())
        <p class="muted">No se detectaron partidas con diferencia entre Debe y Haber en este momento.</p>
    @else
        <div class="table-wrap auditoria-tabla-contenedor" tabindex="0" role="region" aria-label="Partidas para revisar">
            <table class="auditoria-tabla" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID Partida</th>
                        <th scope="col" role="columnheader">Fecha</th>
                        <th scope="col" role="columnheader">Concepto / Referencia</th>
                        <th scope="col" role="columnheader">Debe</th>
                        <th scope="col" role="columnheader">Haber</th>
                        <th scope="col" role="columnheader">Diferencia</th>
                        <th scope="col" role="columnheader">Estado</th>
                        <th scope="col" role="columnheader">Acción</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($partidasDesbalanceadas as $partida)
                        @php($debe = round((float) ($partida->detalles_sum_debe ?? 0), 2))
                        @php($haber = round((float) ($partida->detalles_sum_haber ?? 0), 2))
                        @php($diff = round(abs($debe - $haber), 2))
                        <tr role="row">
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">ID Partida</span>#{{ $partida->getKey() }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Fecha</span>{{ $partida->fecha?->format('d/m/Y') ?? '—' }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Concepto / Referencia</span>{{ $partida->concepto ?? $partida->descripcion ?? 'Partida contable' }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Debe</span>{{ number_format($debe, 2) }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Haber</span>{{ number_format($haber, 2) }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Diferencia</span><strong>{{ number_format($diff, 2) }}</strong></td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Estado</span><span class="auditoria-estado">Desbalanceada</span></td>
                            <td role="cell" class="auditoria-celda auditoria-celda-accion"><span class="auditoria-celda-nombre" aria-hidden="true">Acción</span><a class="enlace-tabla" href="{{ route('partidas.show', $partida) }}">Ver detalle</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @include('auditor._paginacion', ['paginas' => $partidasDesbalanceadas, 'etiqueta' => 'Páginas de partidas desbalanceadas'])
</div>

<div class="auditoria-section" id="sin-respaldo">
    <h3>Partidas sin respaldo documental asociado</h3>
    @if($partidasSinSoporte->isEmpty())
        <p class="muted">Todas las partidas registradas tienen al menos un documento fuente vinculado.</p>
    @else
        <div class="table-wrap auditoria-tabla-contenedor" tabindex="0" role="region" aria-label="Partidas para revisar">
            <table class="auditoria-tabla" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Partida</th>
                        <th scope="col" role="columnheader">Fecha</th>
                        <th scope="col" role="columnheader">Concepto</th>
                        <th scope="col" role="columnheader">Estado</th>
                        <th scope="col" role="columnheader">Acción</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($partidasSinSoporte as $partida)
                        <tr role="row">
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Partida</span>#{{ $partida->numero_partida ?? $partida->getKey() }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Fecha</span>{{ $partida->fecha?->format('d/m/Y') ?? '—' }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Concepto</span>{{ $partida->concepto }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Estado</span><span class="auditoria-estado">Sin respaldo</span></td>
                            <td role="cell" class="auditoria-celda auditoria-celda-accion"><span class="auditoria-celda-nombre" aria-hidden="true">Acción</span><a class="enlace-tabla" href="{{ route('partidas.show', $partida) }}">Ver detalle</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @include('auditor._paginacion', ['paginas' => $partidasSinSoporte, 'etiqueta' => 'Páginas de partidas sin respaldo'])
</div>

<div class="auditoria-section" id="registrar-observacion">
    <h3>Registrar observación o hallazgo sobre reporte</h3>
    @if($reportesDisponibles->isEmpty() || $contadoresDisponibles->isEmpty())
        <p class="muted">No hay reportes o usuarios Contador activos disponibles para asignar una observación en este momento.</p>
    @else
        <form method="POST" action="{{ route('auditoria.observaciones.store') }}">
            @csrf
            <div class="auditoria-form-grid">
                <div class="auditoria-field">
                    <label for="id_reporte">Reporte auditado</label>
                    <select id="id_reporte" name="id_reporte" required>
                        <option value="">Seleccione un reporte</option>
                        @foreach($reportesDisponibles as $rep)
                            <option value="{{ $rep->id }}" @selected((string) old('id_reporte') === (string) $rep->id)>
                                {{ $rep->nombre ?? ('Reporte #' . $rep->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="auditoria-field">
                    <label for="id_contador">Contador responsable</label>
                    <select id="id_contador" name="id_contador" required>
                        <option value="">Seleccione un contador</option>
                        @foreach($contadoresDisponibles as $cnt)
                            <option value="{{ $cnt->getKey() }}" @selected((string) old('id_contador') === (string) $cnt->getKey())>
                                {{ $cnt->nombre }} {{ $cnt->apellido }} ({{ $cnt->usuario }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="auditoria-field">
                    <label for="prioridad">Prioridad</label>
                    <select id="prioridad" name="prioridad" required>
                        @foreach(\App\Models\ObservacionReporte::PRIORIDADES as $clave => $etiqueta)
                            <option value="{{ $clave }}" @selected(old('prioridad', 'MEDIA') === $clave)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="auditoria-field" style="margin-bottom: 0.9rem;">
                <label for="comentario">Detalle de la observación o hallazgo</label>
                <textarea id="comentario" name="comentario" rows="3" minlength="5" maxlength="2000" required placeholder="Describa el hallazgo, inconsistencia o evidencia verificada...">{{ old('comentario') }}</textarea>
            </div>
            <button class="button" type="submit">Registrar observación</button>
        </form>
    @endif
</div>

<div class="auditoria-section" id="observaciones-recientes">
    <h3>Seguimiento de observaciones</h3>
    <form class="auditoria-filtros" method="GET" action="{{ route('auditoria.index') }}#observaciones-recientes">
        <div class="auditoria-form-grid">
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    @foreach(\App\Models\ObservacionReporte::ESTADOS as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected(($filtros['estado'] ?? null) === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Prioridad
                <select name="prioridad">
                    <option value="">Todas</option>
                    @foreach(\App\Models\ObservacionReporte::PRIORIDADES as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected(($filtros['prioridad'] ?? null) === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Contador responsable
                <select name="contador">
                    <option value="">Todos</option>
                    @foreach($contadoresFiltro as $contador)
                        <option value="{{ $contador->getKey() }}" @selected((string) ($filtros['contador'] ?? '') === (string) $contador->getKey())>{{ $contador->nombre }} {{ $contador->apellido }} ({{ $contador->usuario }})</option>
                    @endforeach
                </select>
            </label>
            <label>Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
            <label>Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
        </div>
        <div class="actions">
            <button type="submit">Filtrar observaciones</button>
            @if(array_filter($filtros))
                <a class="button secondary" href="{{ route('auditoria.index') }}#observaciones-recientes">Limpiar filtros</a>
            @endif
        </div>
    </form>
    <p class="muted">{{ $observaciones->total() }} observaciones encontradas</p>
    @forelse($observaciones as $obs)
        <details class="auditoria-observacion">
            <summary>
                <span><strong>{{ $obs->reporte?->nombre ?? ('Reporte #'.$obs->id_reporte) }}</strong><small>Observación #{{ $obs->getKey() }} · {{ $obs->fecha_observacion?->format('d/m/Y') ?? 'Sin fecha' }}</small></span>
                <span @class(['auditoria-etiqueta', 'auditoria-etiqueta-alta' => $obs->prioridad === \App\Models\ObservacionReporte::PRIORIDAD_ALTA])>Prioridad {{ $obs->etiquetaPrioridad() }}</span>
                <span class="auditoria-etiqueta">{{ $obs->etiquetaEstado() }}</span>
                <span class="auditoria-ver-detalle"><span>Ver detalle</span><span>Cerrar detalle</span></span>
            </summary>
            <div class="auditoria-observacion-cuerpo">
                <dl class="auditoria-datos">
                    <div><dt>Reporte relacionado</dt><dd>#{{ $obs->id_reporte }} · {{ $obs->reporte?->etiquetaEstadoRevision() ?? 'Sin estado' }}</dd></div>
                    <div><dt>Contador responsable</dt><dd>{{ $obs->contador?->nombre }} {{ $obs->contador?->apellido }}</dd></div>
                </dl>
                <h4>Hallazgo</h4>
                <p>{{ $obs->comentario }}</p>
                <h4>Respuesta del contador</h4>
                <p>{{ $obs->respuesta_contador ?? 'Pendiente de respuesta.' }}</p>
                <h4>Seguimiento registrado</h4>
                <ul>
                    <li>Registrada{{ $obs->fecha_observacion ? ' el '.$obs->fecha_observacion->format('d/m/Y H:i') : '' }}@if($obs->auditor) por {{ $obs->auditor->nombre }} {{ $obs->auditor->apellido }}@endif</li>
                    @if($obs->fecha_vista)<li>Vista el {{ $obs->fecha_vista->format('d/m/Y H:i') }}</li>@endif
                    @if($obs->fecha_respuesta)<li>Respondida el {{ $obs->fecha_respuesta->format('d/m/Y H:i') }}</li>@endif
                </ul>
            </div>
        </details>
    @empty
        <p class="muted">No hay observaciones para los filtros seleccionados.</p>
    @endforelse
    @include('auditor._paginacion', ['paginas' => $observaciones, 'etiqueta' => 'Páginas de observaciones'])
</div>

<details class="auditoria-section" id="evidencias" @if(request()->has('pagina_evidencias')) open @endif>
    <summary><h3>Verificación de evidencias y documentos fuente</h3></summary>
    @if($documentosObservados->isEmpty())
        <p class="muted">Todos los documentos fuente registrados cuentan con hash SHA-256 y metadatos de archivo verificados.</p>
    @else
        <div class="table-wrap auditoria-tabla-contenedor" tabindex="0" role="region" aria-label="Evidencias observadas">
            <table class="auditoria-tabla" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Documento</th>
                        <th scope="col" role="columnheader">Tipo</th>
                        <th scope="col" role="columnheader">MIME / Bytes</th>
                        <th scope="col" role="columnheader">Hash SHA-256</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($documentosObservados as $doc)
                        <tr role="row">
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">ID</span>#{{ $doc->getKey() }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Documento</span><a href="{{ route('documentos.show', $doc) }}">{{ $doc->nombre_documento }}</a></td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Tipo</span>{{ $doc->tipo_documento }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">MIME / Bytes</span>{{ $doc->mime_verificado ?? 'Sin MIME' }} ({{ (int) ($doc->archivo_bytes ?? 0) }} B)</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Hash SHA-256</span>{{ $doc->archivo_sha256 ? substr($doc->archivo_sha256, 0, 16) . '...' : 'Sin hash SHA-256' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @include('auditor._paginacion', ['paginas' => $documentosObservados, 'etiqueta' => 'Páginas de evidencias'])
</details>

<details class="auditoria-section" id="reversiones">
    <summary><h3>Partidas con reversión o ajuste contable</h3></summary>
    @if($partidasConReversa->isEmpty())
        <p class="muted">No se registran partidas reversadas o con ajuste en este momento.</p>
    @else
        <div class="table-wrap auditoria-tabla-contenedor" tabindex="0" role="region" aria-label="Resultados de auditoría">
            <table class="auditoria-tabla" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Partida</th>
                        <th scope="col" role="columnheader">Fecha</th>
                        <th scope="col" role="columnheader">Concepto</th>
                        <th scope="col" role="columnheader">Reversa / Ajuste</th>
                        <th scope="col" role="columnheader">Motivo</th>
                        <th scope="col" role="columnheader">Acción</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($partidasConReversa as $partida)
                        <tr role="row">
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Partida</span>#{{ $partida->numero_partida ?? $partida->getKey() }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Fecha</span>{{ $partida->fecha?->format('d/m/Y') ?? '—' }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Concepto</span>{{ $partida->concepto }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Reversa / Ajuste</span>
                                @if(!empty($partida->reversa_de))
                                    Reversa de #{{ $partida->reversa_de }}
                                @endif
                                @if(!empty($partida->tipo_ajuste))
                                    {{ !empty($partida->reversa_de) ? ' · ' : '' }}Ajuste: {{ $partida->tipo_ajuste }}
                                @endif
                            </td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Motivo</span>{{ $partida->motivo_reversion ?? '—' }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-accion"><span class="auditoria-celda-nombre" aria-hidden="true">Acción</span><a class="enlace-tabla" href="{{ route('partidas.show', $partida) }}">Ver partida</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</details>

<details class="auditoria-section" id="proyectos-economicos">
    <summary><h3>Proyectos de Ingeniería Económica ({{ $proyectosCount }})</h3></summary>
    @if($proyectosEconomicos->isEmpty())
        <p class="muted">No hay proyectos registrados en Ingeniería Económica.</p>
    @else
        <div class="table-wrap auditoria-tabla-contenedor" tabindex="0" role="region" aria-label="Resultados de auditoría">
            <table class="auditoria-tabla" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Proyecto</th>
                        <th scope="col" role="columnheader">Organización</th>
                        <th scope="col" role="columnheader">Tipo / Estado</th>
                        <th scope="col" role="columnheader">Responsable</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($proyectosEconomicos as $proyecto)
                        <tr role="row">
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">ID</span>#{{ $proyecto->id }}</td>
                            <td role="cell" class="auditoria-celda auditoria-celda-ancha"><span class="auditoria-celda-nombre" aria-hidden="true">Proyecto</span>{{ $proyecto->nombre }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Organización</span>{{ $proyecto->organizacion ?? '—' }}</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Tipo / Estado</span>{{ $proyecto->tipo_decision }} ({{ $proyecto->estado }})</td>
                            <td role="cell" class="auditoria-celda"><span class="auditoria-celda-nombre" aria-hidden="true">Responsable</span>{{ $proyecto->usuario->usuario ?? ('Usuario #' . $proyecto->id_usuario) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</details>

<script>
    document.querySelector('a[href="#evidencias"]').addEventListener('click', () => {
        document.getElementById('evidencias').open = true;
    });
</script>
@endsection
