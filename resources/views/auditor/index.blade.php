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

    .auditoria-alert-ok {
        border: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #166534;
        padding: 0.7rem 0.95rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        font-size: 0.92rem;
    }

    .auditoria-alert-error {
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #991b1b;
        padding: 0.7rem 0.95rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }
</style>
@endpush

@section('content')
<div class="auditoria-header">
    <div>
        <h2>Centro de Auditoría y Verificación</h2>
        <p class="muted">Revisión de información contable, evidencias documentales e irregularidades — Auditor: {{ $user->nombre }} {{ $user->apellido }}.</p>
    </div>
    <div class="actions">
        <a class="button secondary" href="{{ route('panel.auditor') }}">&larr; Panel del rol</a>
    </div>
</div>

@if(session('status'))
    <div class="auditoria-alert-ok">{{ session('status') }}</div>
@endif

@if($errors->any())
    <div class="auditoria-alert-error">
        <strong>Revise los datos del formulario:</strong>
        <ul style="margin: 0.35rem 0 0 1.2rem;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<p class="muted">Indicadores de control interno y verificación documental en modo de consulta para auditoría.</p>

<div class="auditoria-grid">
    <div class="auditoria-card">
        <span class="auditoria-card__label">Partidas registradas</span>
        <span class="auditoria-card__value">{{ $partidasCount }}</span>
        <span class="auditoria-card__meta">Sin soporte documental: {{ $partidasSinSoporte->count() }}</span>
    </div>
    <div class="auditoria-card">
        <span class="auditoria-card__label">Documentos fuente</span>
        <span class="auditoria-card__value">{{ $documentosCount }}</span>
        <span class="auditoria-card__meta">Archivos sin hash SHA-256: {{ $documentosSinHash }}</span>
    </div>
    <div class="auditoria-card">
        <span class="auditoria-card__label">Partidas desbalanceadas</span>
        <span class="auditoria-card__value">{{ $partidasDesbalanceadas->count() }}</span>
        <span class="auditoria-card__meta">Diferencia entre Debe y Haber</span>
    </div>
    <div class="auditoria-card">
        <span class="auditoria-card__label">Proyectos económicos</span>
        <span class="auditoria-card__value">{{ $proyectosCount }}</span>
        <span class="auditoria-card__meta">Obs. pendientes: {{ $observacionesPendientes }} · Reportes: {{ $reportesCount }}</span>
    </div>
</div>

<div class="auditoria-section">
    <h3>Detección de irregularidades en partidas contables</h3>
    @if($partidasDesbalanceadas->isEmpty())
        <p class="muted">No se detectaron partidas con diferencia entre Debe y Haber en este momento.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Partida</th>
                        <th>Fecha</th>
                        <th>Concepto / Referencia</th>
                        <th>Debe</th>
                        <th>Haber</th>
                        <th>Diferencia</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($partidasDesbalanceadas as $partida)
                        @php($debe = round((float) ($partida->detalles_sum_debe ?? 0), 2))
                        @php($haber = round((float) ($partida->detalles_sum_haber ?? 0), 2))
                        @php($diff = round(abs($debe - $haber), 2))
                        <tr>
                            <td>#{{ $partida->getKey() }}</td>
                            <td>{{ $partida->fecha ?? '—' }}</td>
                            <td>{{ $partida->concepto ?? $partida->descripcion ?? 'Partida contable' }}</td>
                            <td>{{ number_format($debe, 2) }}</td>
                            <td>{{ number_format($haber, 2) }}</td>
                            <td><strong>{{ number_format($diff, 2) }}</strong></td>
                            <td><a class="button secondary" href="{{ route('partidas.show', $partida) }}">Ver partida</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="auditoria-section">
    <h3>Partidas sin respaldo documental asociado</h3>
    @if($partidasSinSoporte->isEmpty())
        <p class="muted">Todas las partidas registradas tienen al menos un documento fuente vinculado.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Partida</th>
                        <th>Fecha</th>
                        <th>Concepto</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($partidasSinSoporte as $partida)
                        <tr>
                            <td>#{{ $partida->numero_partida ?? $partida->getKey() }}</td>
                            <td>{{ $partida->fecha }}</td>
                            <td>{{ $partida->concepto }}</td>
                            <td><a class="button secondary" href="{{ route('partidas.show', $partida) }}">Revisar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="auditoria-section">
    <h3>Verificación de evidencias y documentos fuente</h3>
    @if($documentosObservados->isEmpty())
        <p class="muted">Todos los documentos fuente registrados cuentan con hash SHA-256 y metadatos de archivo verificados.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Documento</th>
                        <th>Tipo</th>
                        <th>MIME / Bytes</th>
                        <th>Hash SHA-256</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($documentosObservados as $doc)
                        <tr>
                            <td>#{{ $doc->getKey() }}</td>
                            <td>{{ $doc->nombre_documento }}</td>
                            <td>{{ $doc->tipo_documento }}</td>
                            <td>{{ $doc->mime_verificado ?? 'Sin MIME' }} ({{ (int) ($doc->archivo_bytes ?? 0) }} B)</td>
                            <td>{{ $doc->archivo_sha256 ? substr($doc->archivo_sha256, 0, 16) . '...' : 'Sin hash SHA-256' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="auditoria-section">
    <h3>Partidas con reversión o ajuste contable</h3>
    @if($partidasConReversa->isEmpty())
        <p class="muted">No se registran partidas reversadas o con ajuste en este momento.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Partida</th>
                        <th>Fecha</th>
                        <th>Concepto</th>
                        <th>Reversa / Ajuste</th>
                        <th>Motivo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($partidasConReversa as $partida)
                        <tr>
                            <td>#{{ $partida->numero_partida ?? $partida->getKey() }}</td>
                            <td>{{ $partida->fecha }}</td>
                            <td>{{ $partida->concepto }}</td>
                            <td>
                                @if(!empty($partida->reversa_de))
                                    Reversa de #{{ $partida->reversa_de }}
                                @endif
                                @if(!empty($partida->tipo_ajuste))
                                    {{ !empty($partida->reversa_de) ? ' · ' : '' }}Ajuste: {{ $partida->tipo_ajuste }}
                                @endif
                            </td>
                            <td>{{ $partida->motivo_reversion ?? '—' }}</td>
                            <td><a class="button secondary" href="{{ route('partidas.show', $partida) }}">Ver partida</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="auditoria-section">
    <h3>Consulta de proyectos de Ingeniería Económica</h3>
    @if($proyectosEconomicos->isEmpty())
        <p class="muted">No hay proyectos registrados en Ingeniería Económica.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Proyecto</th>
                        <th>Organización</th>
                        <th>Tipo / Estado</th>
                        <th>Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($proyectosEconomicos as $proyecto)
                        <tr>
                            <td>#{{ $proyecto->id }}</td>
                            <td>{{ $proyecto->nombre }}</td>
                            <td>{{ $proyecto->organizacion ?? '—' }}</td>
                            <td>{{ $proyecto->tipo_decision }} ({{ $proyecto->estado }})</td>
                            <td>{{ $proyecto->usuario->usuario ?? ('Usuario #' . $proyecto->id_usuario) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="auditoria-section">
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

<div class="auditoria-section">
    <h3>Observaciones y hallazgos recientes</h3>
    @if($observacionesRecientes->isEmpty())
        <p class="muted">Aún no hay observaciones registradas sobre reportes.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Reporte</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Comentario</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($observacionesRecientes as $obs)
                        <tr>
                            <td>#{{ $obs->getKey() }}</td>
                            <td>{{ $obs->reporte->nombre ?? ('Reporte #' . $obs->id_reporte) }}</td>
                            <td>{{ method_exists($obs, 'etiquetaPrioridad') ? $obs->etiquetaPrioridad() : $obs->prioridad }}</td>
                            <td>{{ method_exists($obs, 'etiquetaEstado') ? $obs->etiquetaEstado() : $obs->estado }}</td>
                            <td>{{ $obs->comentario }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
