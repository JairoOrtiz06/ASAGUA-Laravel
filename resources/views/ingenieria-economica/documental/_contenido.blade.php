@use('App\Services\IngenieriaEconomica\ContextoEvaluacion')

@php
    use App\Models\IngenieriaEconomica\Concepto;
    use App\Models\IngenieriaEconomica\Evaluacion;
    use App\Services\IngenieriaEconomica\DecimalFinanciero;
    use App\Services\IngenieriaEconomica\MemoriaCalculoService;
    use Brick\Math\BigDecimal;

    $r = $informe['evaluacion'];
    $memoria = app(MemoriaCalculoService::class);
    $e = $r['escenario'];
    $calidad = $informe['calidad'];
    $moneda = $r['moneda'];
    $fecha = fn ($v) => \Carbon\CarbonImmutable::parse($v)->format('d/m/Y');
    $importe = fn ($v) => DecimalFinanciero::dinero(BigDecimal::of($v));
    $decimal = fn ($v) => DecimalFinanciero::mostrar(BigDecimal::of($v),12);
    $porcentaje = fn ($v) => $decimal(BigDecimal::of($v)->multipliedBy(100)).' %';
@endphp

@if (!$pdf && ($informe['estudiantes'] || $informe['docentes']))
    @if ($informe['estudiantes'])<p class="description">Estudiantes · {{ $informe['estudiantes'] }}</p>@endif
    @if ($informe['docentes'])<p class="description">Docentes · {{ $informe['docentes'] }}</p>@endif
@endif
<section class="section">
    <h3>Resumen ejecutivo</h3>
    <p>Resultado calculado de la evaluación guardada #{{ $informe['evaluacion_id'] }} del {{ $fecha($informe['evaluacion_fecha']) }}.
        Motor {{ $r['version'] }} · {{ Evaluacion::PERSPECTIVAS_PRESENTACION[$r['perspectiva']] }} · {{ $moneda }}.</p>
    <p>{{ count($r['alternativas']) }} alternativa(s) estudiada(s). Estado de emisión {{ $informe['estado'] }}. Bloqueos documentales {{ count($calidad['bloqueos']) }}.</p>
    @if ($r['advertencias'])
        <div class="{{ $pdf ? 'errors' : 'economia-aviso' }}">
            <strong>Advertencias de la evaluación</strong>
            <ul>@foreach ($r['advertencias'] as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
        </div>
    @endif
    @if ($calidad['bloqueos'])
        <div class="{{ $pdf ? 'errors' : 'economia-bloqueo' }}">
            <strong>Bloqueos para emitir como validado</strong>
            <ul>@foreach ($calidad['bloqueos'] as $b)<li>{{ $b['requisito'] }} · {{ $b['detalle'] }}</li>@endforeach</ul>
            @if (!$pdf && isset($proyecto))
                <a href="{{ ContextoEvaluacion::enlace('validacion',[$proyecto,'evaluacion_id'=>$informe['evaluacion_id']]) }}">Consultar validación actual del proyecto</a>
            @endif
        </div>
    @endif

    @if (isset($informe['resumen']['alternativas']))
        <ul>@foreach ($informe['resumen']['conclusiones'] as $conclusion)<li>{{ $conclusion }}</li>@endforeach</ul>
    @endif

    <h3>Problema y alternativas</h3>
    <p class="description">{{ $informe['descripcion_problema'] ?? 'El proyecto no tiene una descripción registrada al emitir el informe.' }}</p>
    <p>Organización {{ $r['proyecto']['organizacion'] ?? 'Sin registrar' }} · Tipo de decisión {{ $r['proyecto']['tipo_decision'] }} · Fecha base {{ $fecha($e['base']) }}.</p>
    <p>La fecha base separa los movimientos pertinentes de los anteriores. Para estudiar una decisión histórica con otra fecha se necesita una evaluación separada.</p>
    <ul>@foreach ($r['alternativas'] as $id => $a)<li>{{ $a['nombre'] }} · Viabilidad técnica guardada {{ $a['viabilidad'] }}.
        @foreach ($informe['resumen']['alternativas'][$id]['etiquetas'] ?? [] as $etiqueta)
            <p>{{ $etiqueta }}</p>
        @endforeach
        @if ($a['observaciones'])<p class="description">{{ $a['observaciones'] }}</p>@endif</li>@endforeach</ul>

    <h3>Escenario, TMAR y equivalencias</h3>
    <p>{{ $e['nombre'] }} · {{ $e['horizonte'] }} años · Cierre {{ $fecha($e['fin']) }} · Periodicidad del descuento {{ $e['periodicidad'] }}.</p>
    <p>TMAR original {{ $e['original'] === null ? 'sin cotización registrada' : $porcentaje($e['original']) }} · {{ $e['modalidad_tasa'] ?? '—' }} · {{ $e['periodicidad_tasa'] ?? '—' }}.
        Efectiva anual {{ $porcentaje($e['anual']) }} · Efectiva del período {{ $porcentaje($e['tasa']) }}.</p>
    <p class="description">Estado TMAR {{ $e['estado_tasa'] }} · {{ $e['fuente_tasa'] ?? 'Sin fuente registrada' }}.</p>
    <p>{{ $r['convencion'] }} {{ $r['supuesto_horizonte'] }}</p>
    @if ($r['supuestos'])<p class="description">Supuestos de la evaluación · {{ $r['supuestos'] }}</p>@endif
</section>

<section class="section">
    <h3>Inversiones, costos e indicadores</h3>
    <div class="table-wrap tabla-contable--apilada"><table>
        <thead><tr><th>Alternativa</th><th>Inversión nominal</th><th>Costos recurrentes de caja</th><th>Oportunidad incluida</th><th>VAN ({{ $moneda }})</th><th>VPC ({{ $moneda }})</th><th>CAUE ({{ $moneda }}/año)</th></tr></thead>
        <tbody>@foreach ($r['alternativas'] as $id=>$a)
            <tr><th scope="row">{{ $a['nombre'] }}</th>
                <td data-label="Inversión nominal">{{ $importe($informe['resumen']['resultados'][$id]['inversion']) }}</td>
                <td data-label="Costos recurrentes de caja">{{ $importe($informe['resumen']['resultados'][$id]['recurrente']) }}</td>
                <td data-label="Oportunidad incluida">{{ $importe($informe['resumen']['resultados'][$id]['oportunidad']) }}</td>
                <td data-label="VAN ({{ $moneda }})">{{ $importe($a['indicadores']['van']) }}</td>
                <td data-label="VPC ({{ $moneda }})">{{ $importe($a['indicadores']['vpc']) }}</td>
                <td data-label="CAUE ({{ $moneda }}/año)">{{ $importe($a['indicadores']['caue']) }}</td>
            </tr>
        @endforeach</tbody>
    </table></div>
    @foreach ($r['alternativas'] as $a)
        <p><strong>{{ $a['nombre'] }}</strong> · RCB {{ $a['indicadores']['rcb'] === null ? 'No aplicable con los datos actuales' : $decimal($a['indicadores']['rcb']) }} ·
            TIR {{ MemoriaCalculoService::estadoTir($a['indicadores']['tir']) }}.
            @foreach ($a['indicadores']['tir']['raices'] as $raiz) {{ $porcentaje($raiz['tasa']) }} efectiva por período. @endforeach</p>
        @if (isset($informe['resumen']['alternativas']))
            <ul>@foreach ($memoria->describir($a, $e) as $clave => $detalle)
                <li>{{ strtoupper($clave) }} · {{ $detalle['interpretacion'] }}</li>
            @endforeach</ul>
        @endif
        @if ($a['avisos'])<ul>@foreach ($a['avisos'] as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>@endif
    @endforeach

    @if (isset($r['fiscal']))
        @include('ingenieria-economica.evaluaciones._resultado-fiscal')
    @elseif (array_key_exists('condicion_fiscal', $informe))
        <p>{{ $informe['condicion_fiscal'] }}</p>
    @endif

    <h3>Comparación incremental</h3>
    @forelse ($r['comparaciones'] as $c)
        <p>{{ $r['alternativas'][$c['id_a']]['nombre'] }} − {{ $r['alternativas'][$c['id_b']]['nombre'] }}
            · VAN incremental {{ $importe($c['van']) }} {{ $moneda }} · Diferencia VPC {{ $importe($c['diferencia_vpc']) }} {{ $moneda }} · Diferencia CAUE {{ $importe($c['diferencia_caue']) }} {{ $moneda }}/año.
            {{ $informe['resumen']['pares'][$c['id_a']][$c['id_b']] ?? $c['criterio'] }}</p>
        <p>TIR incremental · {{ MemoriaCalculoService::estadoTir($c['tir']) }}.
            @foreach ($c['tir']['raices'] as $raiz) {{ $porcentaje($raiz['tasa']) }} por período. @endforeach</p>
    @empty
        <p>La evaluación contiene una sola alternativa; no hay diferencia incremental.</p>
    @endforelse
</section>

@if ($informe['sensibilidad'])
    @include('ingenieria-economica.documental._sensibilidad',['s'=>$informe['sensibilidad']])
@else
    <p class="muted">No se seleccionó una versión de sensibilidad para este informe.</p>
@endif
@if ($informe['calculos'])
    @include('ingenieria-economica.documental._activos')
@else
    <p class="muted">No se seleccionaron cálculos de depreciación, amortización o reemplazo.</p>
@endif

<section class="section">
    <h3>Conclusiones y recomendaciones condicionadas</h3>
    <ul>@foreach ($informe['resumen']['conclusiones'] as $c)<li>{{ $c }}</li>@endforeach</ul>
    @if ($informe['comentarios'])
        <h4>Comentarios del analista</h4><p class="description">{{ $informe['comentarios'] }}</p>
    @endif

    @include('ingenieria-economica.documental._fuentes-informe')
</section>

@include('ingenieria-economica.documental._calidad')
@include('ingenieria-economica.documental._anexos-informe')
