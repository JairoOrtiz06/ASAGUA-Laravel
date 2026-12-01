@extends('layouts.app')

@section('content')
<div class="topbar"><div><h1>Bitácora del sistema</h1><p class="muted">Acciones contables y decisiones económicas importantes.</p></div><x-volver :destino="route('panel.admin')" texto="Volver al panel" /></div>
<form method="GET" class="form-grid" style="margin-bottom:18px">
    <label>Desde<input type="date" name="desde" value="{{ $filtro['desde'] ?? '' }}"></label>
    <label>Hasta<input type="date" name="hasta" value="{{ $filtro['hasta'] ?? '' }}"></label>
    <label>Tipo de actividad<select name="accion"><option value="">Todas</option>
        @foreach(['ajuste_contable' => 'Ajuste contable', 'cierre_contable' => 'Cierre de período', 'estado_financiero_exportado' => 'Estado financiero exportado', 'evaluacion_economica' => 'Evaluación económica guardada', 'informe_economico' => 'Informe económico emitido', 'evidencia_validada' => 'Evidencia validada'] as $codigo => $nombre)
            <option value="{{ $codigo }}" @selected(($filtro['accion'] ?? '') === $codigo)>{{ $nombre }}</option>
        @endforeach
    </select></label>
    <div class="actions"><button class="button" type="submit">Filtrar</button><a class="button secondary" href="{{ route('admin.bitacora.index') }}">Limpiar</a></div>
</form>
<div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Actividad</th><th>Responsable</th><th>Detalle</th><th>Correo</th></tr></thead><tbody>
@forelse($eventos as $evento)
<tr><td>{{ $evento->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $evento->titulo }}</td><td>{{ $evento->actor_nombre }}<br><small>{{ $evento->actor_usuario }}</small></td><td>{{ $evento->descripcion }}
    @if($evento->contexto)<details><summary>Ver datos del evento</summary><pre>{{ json_encode($evento->contexto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@endif
</td><td>{{ ['enviado'=>'Enviado','parcial'=>'Parcial','fallido'=>'Fallido','sin_administradores'=>'Sin administradores','sin_configurar'=>'SMTP sin configurar','pendiente'=>'Pendiente'][$evento->correo_estado] ?? $evento->correo_estado }}</td></tr>
@empty<tr><td colspan="5">Todavía no hay actividades importantes registradas.</td></tr>@endforelse
</tbody></table></div>
{{ $eventos->links() }}
@endsection
