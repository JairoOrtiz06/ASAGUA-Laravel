<h3>1. Resumen ejecutivo</h3>
<p>El estudio evalúa {{ count($r['alternativas']) }} alternativa(s) para {{ $r['proyecto']['nombre'] }} desde la perspectiva {{ mb_strtolower($perspectiva) }}. Escenario: {{ $e['nombre'] }}, horizonte de {{ $e['horizonte'] }} años y TMAR efectiva anual de {{ $porcentaje($e['anual']) }}.</p>
<div class="ficha">
    @if (count($lectura['candidatas']) < 2 || ! $lectura['lideres'])
        <strong>Información insuficiente para establecer una preferencia entre alternativas.</strong>
    @else
        <strong>{{ $lectura['soloCostos'] ? 'Menor VPC' : 'Mayor VAN' }}{{ count($lectura['lideres']) > 1 ? ' compartido' : '' }} · {{ $nombres($lectura['lideres']) }}</strong>
        @php $indicadoresLider = $r['alternativas'][$lectura['lideres'][0]]['indicadores']; @endphp
        <p>{{ $importe($indicadoresLider[$lectura['soloCostos'] ? 'vpc' : 'van']) }} {{ $moneda }} bajo los supuestos de la evaluación.
            @if (count($lectura['lideres']) === 1)
                {{ $lectura['soloCostos'] ? 'CAUE: '.$importe($indicadoresLider['caue']).' '.$moneda.'/año.' : 'VPC: '.$importe($indicadoresLider['vpc']).' '.$moneda.'.' }}
            @endif
        </p>
    @endif
    <p>{{ $lectura['condicionado'] ? 'Lectura condicionada a la calidad de los datos, la TMAR y la comparabilidad técnica. Consulta los controles de la sección 9.' : 'Lectura sustentada en las condiciones documentadas para esta versión.' }}</p>
</div>
<p><strong>Validación documental.</strong>
@foreach (\App\Services\IngenieriaEconomica\CalidadProyectoService::ESTADOS as $codigo => $nombre)
    {{ $nombre }}: {{ $calidad['conteos'][$codigo] ?? 0 }}{{ $loop->last ? '.' : ' ·' }}
@endforeach
Bloqueos para emitir como validado: {{ count($calidad['bloqueos']) }}.</p>

<h3>2. Problema y alternativas</h3>
    @if ($informe['estudiantes'] ?? null)<p class="description">Estudiantes · {{ $informe['estudiantes'] }}</p>@endif
    @if ($informe['docentes'] ?? null)<p class="description">Docentes · {{ $informe['docentes'] }}</p>@endif

<p class="description">{{ $informe['descripcion_problema'] ?? 'El proyecto carece de descripción registrada al emitir el informe.' }}</p>
<p>Tipo de decisión: {{ $r['proyecto']['tipo_decision'] }}.</p>
@foreach ($r['alternativas'] as $id => $alternativa)
    <h4>{{ $alternativa['nombre'] }}</h4>
    <p>Viabilidad técnica registrada: {{ str_replace('_', ' ', $alternativa['viabilidad']) }}.</p>
    @if ($alternativa['observaciones'] ?? null)<p class="description">{{ $alternativa['observaciones'] }}</p>@endif
    @foreach ($informe['resumen']['alternativas'][$id]['etiquetas'] ?? [] as $etiqueta)
        <p>{{ $etiqueta }}</p>
    @endforeach
@endforeach

<h3>3. Metodología y supuestos</h3>
<p>Perspectiva {{ $perspectiva }} · {{ $moneda }} · Fecha base {{ $fecha($e['base']) }} · Cierre {{ $fecha($e['fin']) }} · Descuento {{ $e['periodicidad'] }}.</p>
<p>TMAR original {{ $porcentaje($e['original']) }} · {{ $e['modalidad_tasa'] ?? 'Sin modalidad' }} · {{ $e['periodicidad_tasa'] ?? 'Sin periodicidad' }}.
    Efectiva anual {{ $porcentaje($e['anual']) }} · Efectiva por período {{ $porcentaje($e['tasa']) }}.</p>
<p class="description">TMAR {{ $e['estado_tasa'] }} · {{ $e['fuente_tasa'] ?? 'Sin fuente registrada' }}.</p>
<p>{{ $r['convencion'] }} {{ $r['supuesto_horizonte'] }}</p>
<p>Los desembolsos reales corresponden a salidas de caja. Los ahorros, beneficios valorados y costos de oportunidad se interpretan según la perspectiva y la naturaleza registrada de cada movimiento.</p>
@if ($r['supuestos'] ?? null)<p class="description">{{ $r['supuestos'] }}</p>@endif

<h3>4. Inversiones, costos y beneficios</h3>
<p class="inicio-tabla">Montos nominales salvo el valor presente de beneficios. Cifras en {{ $moneda }}.</p>
<table>
    <thead><tr><th width="32%">Alternativa</th><th>Inversión nominal</th><th>Costos recurrentes de caja</th><th>Oportunidad incluida</th><th>VP de beneficios</th></tr></thead>
    <tbody>@foreach ($r['alternativas'] as $id => $a)
        <tr><th scope="row">{{ $a['nombre'] }}</th>
            @foreach (['inversion', 'recurrente', 'oportunidad'] as $clave)
                <td class="numero">{{ $importe($informe['resumen']['resultados'][$id][$clave] ?? null) }}</td>
            @endforeach
            <td class="numero">{{ $importe($a['indicadores']['vp_beneficios'] ?? null) }}</td>
        </tr>
    @endforeach</tbody>
</table>

<h3>5. Resultados de la evaluación económica</h3>
<p class="inicio-tabla">VAN y VPC en {{ $moneda }}. CAUE de costos en {{ $moneda }}/año. TIR aproximada y efectiva por período de descuento.</p>
<table>
    <thead><tr><th width="30%">Alternativa</th><th>VAN</th><th>VPC</th><th>CAUE</th><th>RCB</th><th width="18%">TIR</th></tr></thead>
    <tbody>@foreach ($r['alternativas'] as $a)
        @php $i = $a['indicadores']; @endphp
        <tr><th scope="row">{{ $a['nombre'] }}</th>
            @foreach (['van', 'vpc', 'caue'] as $clave)<td class="numero">{{ $importe($i[$clave] ?? null) }}</td>@endforeach
            <td class="numero">{{ \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::numero($i['rcb'] ?? null, 3, 'No aplicable') }}</td>
            <td>@forelse ($i['tir']['raices'] ?? [] as $raiz)
                {{ $porcentaje($raiz['tasa']) }}<br>
            @empty
                {{ isset($i['tir']) ? $memoria::estadoTir($i['tir']) : 'No calculable' }}
            @endforelse
            @if (($i['tir']['raices'] ?? []) && ($i['tir']['estado'] ?? null) !== 'unica')
                <small>{{ $memoria::estadoTir($i['tir']) }}</small>
            @endif</td>
        </tr>
    @endforeach</tbody>
</table>
@if (count($lectura['candidatas']) > 1)
    @php
        $indicadorGrafico = $lectura['soloCostos'] ? 'vpc' : 'van';
        $maximo = \Brick\Math\BigDecimal::max(...array_map(
            fn ($id) => \Brick\Math\BigDecimal::of($r['alternativas'][$id]['indicadores'][$indicadorGrafico])->abs(),
            $lectura['candidatas'],
        ));
    @endphp
    @if (! $maximo->isZero())
        <h4>{{ strtoupper($indicadorGrafico) }} de las alternativas con datos suficientes</h4>
        <p class="muted inicio-tabla">Longitud proporcional al importe absoluto. Los valores negativos aparecen con signo y barra ocre.</p>
        <table><thead><tr><th width="44%">Alternativa</th><th>Magnitud</th><th width="23%">{{ $moneda }}</th></tr></thead><tbody>
        @foreach ($lectura['candidatas'] as $id)
            @php
                $valor = \Brick\Math\BigDecimal::of($r['alternativas'][$id]['indicadores'][$indicadorGrafico]);
                $ancho = $valor->abs()->multipliedBy(100)->dividedBy($maximo, 2, \Brick\Math\RoundingMode::HalfUp);
            @endphp
            <tr><th scope="row">{{ $r['alternativas'][$id]['nombre'] }}</th>
                <td><span class="barra {{ $valor->isNegative() ? 'negativa' : '' }}" style="width: {{ $ancho }}%"></span></td>
                <td class="numero">{{ $importe($valor) }}</td></tr>
        @endforeach
        </tbody></table>
    @endif
@endif
@if (isset($r['fiscal']))
    <p>Resultados después de impuestos. La memoria del tratamiento fiscal figura en los anexos.</p>
@elseif ($informe['condicion_fiscal'] ?? null)
    <p>{{ $informe['condicion_fiscal'] }}</p>
@endif

<h3>6. Comparación incremental</h3>
@forelse ($r['comparaciones'] as $c)
    <h4>{{ $nombres([$c['id_a']]) }} (A) frente a {{ $nombres([$c['id_b']]) }} (B)</h4>
    <p>A − B · VAN incremental <strong>{{ $importe($c['van']) }} {{ $moneda }}</strong> · Diferencia VPC {{ $importe($c['diferencia_vpc']) }} {{ $moneda }} · Diferencia CAUE {{ $importe($c['diferencia_caue']) }} {{ $moneda }}/año.</p>
    @php $signo = \Brick\Math\BigDecimal::of($c['van'])->getSign(); @endphp
    <p>{{ $signo === 0 ? 'El flujo diferencial descontado es cero.' : 'El flujo diferencial descontado favorece a '.($signo > 0 ? 'A' : 'B').' dentro del alcance calculado.' }}
        {{ $informe['resumen']['pares'][$c['id_a']][$c['id_b']] ?? $c['criterio'] }}</p>
    <p>TIR incremental: {{ $memoria::estadoTir($c['tir']) }}
        @foreach ($c['tir']['raices'] as $raiz) · {{ $porcentaje($raiz['tasa']) }} por período @endforeach.</p>
@empty
    <p>No aplicable a una evaluación de alternativa única.</p>
@endforelse
<p>Para elegir entre alternativas excluyentes se requiere un horizonte comparable, una TMAR consistente y diferencias técnicas y económicas documentadas. La TIR individual por sí sola es insuficiente.</p>

<h3>7. Análisis de sensibilidad</h3>
@if ($s)
    @include('ingenieria-economica.documental._sensibilidad', ['s' => $s])
@else
    <p>Esta versión se emitió sin un análisis de sensibilidad asociado.</p>
@endif

<h3>8. Conclusiones y recomendaciones</h3>
@if (count($lectura['candidatas']) >= 2 && $lectura['lideres'])
    @if ($lectura['soloCostos'])
        <p><strong>Criterio de costo mínimo.</strong> El VPC de {{ $nombres($lectura['lideres']) }} es el menor. El CAUE expresa el costo equivalente anual. La decisión requiere equivalencia del servicio y cobertura suficiente de costos.</p>
    @else
        <p><strong>Criterio de valor económico.</strong> {{ $nombres($lectura['lideres']) }} presenta el mayor VAN entre las alternativas con datos suficientes. El VAN incorpora los beneficios y costos incluidos en la perspectiva evaluada.</p>
        @if ($lectura['menorCosto'] && $lectura['menorCosto'] !== $lectura['lideres'])
            <p>{{ $nombres($lectura['menorCosto']) }} registra el menor VPC. La diferencia responde a que el VPC mide costos y el VAN incorpora también beneficios. Revisa la comparación incremental de la sección 6 para esta decisión.</p>
        @endif
        @if (\Brick\Math\BigDecimal::of($r['alternativas'][$lectura['lideres'][0]]['indicadores']['van'])->getSign() <= 0)
            <p>El VAN máximo es cero o negativo. El orden relativo por sí solo es insuficiente para justificar la inversión a la TMAR aplicada.</p>
        @endif
    @endif
@else
    <p>Completa la información económica y técnica necesaria para comparar alternativas.</p>
@endif
@if ($lectura['condicionado'])
    <p><strong>Decisión condicionada.</strong> Confirma la TMAR, la viabilidad y comparabilidad técnica, las valoraciones estimadas y los controles pendientes antes de adoptar una recomendación definitiva.</p>
@endif
@if ($informe['comentarios'] ?? null)
    <h4>Comentarios del analista</h4><p class="description">{{ $informe['comentarios'] }}</p>
@endif

<h3>9. Estado documental y limitaciones</h3>
@php
    $advertencias = array_unique($r['advertencias'] ?? []);
    $acciones = [
        'Proyecto' => 'Completar el contexto y los datos del proyecto.',
        'Alternativas' => 'Documentar la viabilidad y la comparabilidad de las alternativas.',
        'Escenario' => 'Verificar la TMAR, su fuente y el horizonte del escenario.',
        'Conceptos' => 'Revisar la clasificación y aportar respaldo para los importes.',
        'Flujos' => 'Conciliar los movimientos y su programación con sus fuentes.',
        'Evaluación' => 'Revisar los insumos y guardar una evaluación vigente.',
        'Sensibilidad' => 'Revisar el alcance y los supuestos de las simulaciones.',
        'Activos' => 'Revisar los activos y los cálculos complementarios del alcance.',
    ];
@endphp
@foreach ($advertencias as $aviso)<p>{{ $aviso }}</p>@endforeach
@foreach ($r['alternativas'] as $a)
    @php $avisosAlternativa = array_diff(array_unique($a['avisos'] ?? []), $advertencias); @endphp
    @if ($avisosAlternativa)
        <h4>{{ $a['nombre'] }}</h4>
        <ul>@foreach ($avisosAlternativa as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
    @endif
@endforeach
@php $grupos = collect($calidad['requisitos'])->groupBy(fn ($control) => $control['categoria'] ?? 'Calidad de datos'); @endphp
@foreach ($grupos as $grupo => $controles)
    <h4>{{ $grupo }}</h4>
    @foreach ($controles as $control)
        @php $pendiente = in_array($control['estado'], ['pendiente', 'revision'], true); @endphp
        <div class="control">
            <p class="inicio-tabla"><strong>{{ $control['requisito'] }}</strong> · {{ $control['grupo'] }} ·
                <span class="estado {{ $control['estado'] }}">{{ \App\Services\IngenieriaEconomica\CalidadProyectoService::ESTADOS[$control['estado']] }}</span>
                @if ($pendiente && $control['critico']) · <strong>Bloquea informe validado</strong>@endif
            </p>
            <p class="description">{{ $control['detalle'] }}</p>
            @if ($pendiente)
                <p class="muted">Acción: {{ $acciones[$control['grupo']] ?? 'Revisar el requisito y documentar la corrección.' }}</p>
            @endif
        </div>
    @endforeach
@endforeach
@include('ingenieria-economica.documental._fuentes-informe')
@include('ingenieria-economica.documental._anexos-informe')
@if (isset($r['fiscal']))
    @include('ingenieria-economica.evaluaciones._resultado-fiscal')
@endif
@if ($informe['calculos'])
    @include('ingenieria-economica.documental._activos')
@endif
