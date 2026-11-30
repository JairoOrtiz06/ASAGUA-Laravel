@extends('layouts.ingenieria-economica')

@section('economia-content')
<div class="topbar"><div><h2>Verificación cruzada · E11</h2><p class="muted">{{ $proyecto->nombre }} · Evaluación #{{ $evaluacion->id }}</p></div>
<a class="button secondary" href="{{ route('ingenieria-economica.proyectos.evaluaciones.show', [$proyecto, $evaluacion]) }}">Volver a la evaluación</a></div>
<section class="panel-link"><p>Este reporte reproduce los indicadores desde los flujos conservados en la evaluación y los contrasta con los valores de esa misma versión. La diferencia tolerada es de un centavo.</p>
<p><strong>Fórmulas:</strong> {{ $reporte['formula'] }}</p></section>
@foreach ($reporte['alternativas'] as $alternativa)
<section class="section panel-link"><h3>{{ $alternativa['nombre'] }}</h3>
<p>Tasa por período: {{ $alternativa['tasa_periodo'] }} · TMAR anual: {{ $alternativa['tasa_anual'] }} · Horizonte: {{ $alternativa['horizonte'] }} períodos</p>
<div class="table-wrap"><table><thead><tr><th>Período</th><th>Beneficios</th><th>Costos</th><th>Flujo neto</th><th>Factor P/F</th><th>VP neto</th></tr></thead><tbody>
@foreach ($alternativa['periodos'] as $t => $fila)<tr><th>{{ $t }}</th><td>{{ $fila['beneficios'] }}</td><td>{{ $fila['costos'] }}</td><td>{{ $fila['neto'] }}</td><td>{{ $fila['factor'] }}</td><td>{{ $fila['vp'] }}</td></tr>@endforeach
</tbody></table></div>
<div class="table-wrap section"><table><thead><tr><th>Indicador</th><th>Aplicación</th><th>Recalculado</th><th>Diferencia</th><th>Verificación</th></tr></thead><tbody>
@foreach ($alternativa['comparaciones'] as $fila)<tr><th>{{ $fila['nombre'] }}</th><td>{{ $fila['guardado'] }}</td><td>{{ $fila['recalculado'] }}</td><td>{{ $fila['diferencia'] }}</td><td>{{ $fila['coincide'] ? 'Coincide (≤ 0.01)' : 'Revisar diferencia' }}</td></tr>@endforeach
</tbody></table></div></section>
@endforeach
<p class="muted">La reproducción automática facilita la auditoría; para cumplir la memoria manual, adjunten también el desarrollo y explicación elaborados por el equipo.</p>
@endsection
