<section class="section">
    @unless ($pdf)<h3>Análisis de sensibilidad</h3>@endunless
    <p>#{{ $s['id'] }} · {{ $s['nombre'] }} · {{ $s['estado'] }} · Motor {{ $s['version'] }}. Los valores alternativos representan supuestos de simulación.</p>
    <p class="description">{{ $s['datos']['configuracion']['supuestos'] }}</p>
    <ul>@foreach ($s['datos']['advertencias'] as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
    @if ($s['datos']['configuracion']['modo'] === 'matriz')
        <h4>Matriz de dos variables · {{ count($s['datos']['ejes'][0]) }} × {{ count($s['datos']['ejes'][1]) }}</h4>
        <p>Cada combinación se presenta en una fila por alternativa. Los cruces de VPC se aproximan por interpolación.</p>
        <ul>@forelse ($s['datos']['cruces_matriz'] as [$x,$y])
            <li>X {{ $decimal($x) }} · Y {{ $decimal($y) }}</li>
        @empty<li>Sin cruces detectados en la matriz.</li>@endforelse</ul>
    @endif
    @if ($punto = $s['datos']['equilibrio'])
        <h4>Punto de equilibrio</h4>
        <p>{{ $punto['variable']['nombre'] }} · {{ strtoupper($punto['criterio']) }} · {{ implode(' − ',$punto['par']) }}.
            {{ $punto['estado'] }} Intervalo {{ implode(' a ',$punto['intervalo']) }} · Tolerancia {{ $punto['tolerancia'] }}.</p>
        <ul>@foreach ($punto['cruces'] as $c)
            <li>{{ $decimal($c['valor']) }} {{ $punto['modo'] === 'absoluto' ? $punto['variable']['unidad'] : $punto['modo'] }}
                @if ($punto['es_horas_absolutas']) · {{ $decimal(\Brick\Math\BigDecimal::of($c['valor'])->multipliedBy(60)->toScale(2,\Brick\Math\RoundingMode::HalfUp)) }} min/día @endif
                · Residual {{ $decimal($c['residual']) }} · Δ izquierda {{ $decimal($c['izquierda'][1]) }} · Δ derecha {{ $decimal($c['derecha'][1]) }}.</li>
        @endforeach</ul>
    @endif
    @if ($pdf)
        <p>Importes en {{ $moneda }} y CAUE en {{ $moneda }}/año.</p>
        <p>Escenario base de la evaluación #{{ $informe['evaluacion_id'] }}: TMAR {{ $porcentaje($e['anual']) }} · {{ $e['horizonte'] }} años. Las simulaciones representan supuestos.</p>
        @php $baseVan = \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::lideres($r['alternativas'], $lectura['candidatas'], 'van'); @endphp
    @endif
    @if ($s['datos']['simulaciones'])
        <div class="table-wrap @unless ($pdf) tabla-contable--apilada @endunless"><table>
            <thead><tr><th>Simulación</th><th>Alternativa</th><th>VAN</th><th>VPC</th><th>CAUE/año</th>@if ($pdf)<th>RCB</th>@endif</tr></thead>
            <tbody>
            @if ($pdf)
                @foreach ($r['alternativas'] as $a)
                    <tr><th scope="row">Base</th><td data-label="Alternativa">{{ $a['nombre'] }}</td>
                        <td data-label="VAN">{{ $importe($a['indicadores']['van']) }}</td>
                        <td data-label="VPC">{{ $importe($a['indicadores']['vpc']) }}</td>
                        <td data-label="CAUE/año">{{ $importe($a['indicadores']['caue']) }}</td>
                        @if ($pdf)<td data-label="RCB">{{ \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::numero($a['indicadores']['rcb'] ?? null, 3, 'No aplicable') }}</td>@endif
                    </tr>
                @endforeach
            @endif
            @foreach ($s['datos']['simulaciones'] as $fila)
                @foreach ($fila['alternativas'] as $id=>$a)
                    <tr><th scope="row">{{ $fila['nombre'] }}</th><td data-label="Alternativa">{{ $r['alternativas'][$id]['nombre'] }}</td>
                        <td data-label="VAN">{{ $importe($a['indicadores']['van']) }}</td>
                        <td data-label="VPC">{{ $importe($a['indicadores']['vpc']) }}</td>
                        <td data-label="CAUE/año">{{ $importe($a['indicadores']['caue']) }}</td>
                        @if ($pdf)<td data-label="RCB">{{ \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::numero($a['indicadores']['rcb'] ?? null, 3, 'No aplicable') }}</td>@endif
                    </tr>
                @endforeach
            @endforeach</tbody>
        </table></div>
        @foreach ($s['datos']['simulaciones'] as $fila)
            <h4>{{ $fila['nombre'] }} · TMAR {{ $porcentaje($fila['anual']) }} · {{ $fila['horizonte'] }} años</h4>
            @if (isset($fila['lectura_costos']) && $s['datos']['configuracion']['modo'] === 'matriz')
                <p>{{ $fila['lectura_costos']['estado'] }}
                    @if ($idMenor = $fila['lectura_costos']['menor']) · {{ $r['alternativas'][$idMenor]['nombre'] }} @endif
                    @if ($fila['lectura_costos']['preliminar']) · Comparación preliminar @endif
                </p>
            @endif
            @if ($pdf)
                @php
                    $candidatasSimulacion = array_diff($lectura['candidatas'], $fila['lectura_costos']['excluidas'] ?? []);
                    $lideresSimulacion = \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::lideres($fila['alternativas'], $candidatasSimulacion, 'van');
                @endphp
                @if (count($candidatasSimulacion) >= 2 && $lideresSimulacion)
                    <p>Mayor VAN{{ count($lideresSimulacion) > 1 ? ' compartido' : '' }}: {{ $nombres($lideresSimulacion) }}.
                    @if (array_diff($lectura['candidatas'], $candidatasSimulacion))
                        La simulación compara un conjunto distinto de alternativas elegibles.
                    @else
                        {{ array_diff($baseVan, $lideresSimulacion) || array_diff($lideresSimulacion, $baseVan) ? 'La posición por VAN cambia respecto de la base.' : 'La posición por VAN coincide con la base.' }}
                    @endif
                    @if ($lectura['soloCostos']) En un estudio de costo mínimo, interpreta el VPC entre servicios equivalentes. @endif</p>
                @else
                    <p>Sin comparación de VAN entre alternativas con datos suficientes.</p>
                @endif
            @endif
            @if ($fila['supuesto'])<p class="description">{{ $fila['supuesto'] }}</p>@endif
            <ul>@foreach ($fila['variables'] as $v)
                <li>{{ $v['nombre'] }} · @if ($pdf)
                {{ \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::numero($v['base'], 2) }} → {{ \App\Services\IngenieriaEconomica\PresentacionInformeEconomico::numero($v['nuevo'], 2) }} {{ $v['unidad'] }}
            @else
                {{ $decimal($v['base']) }} → {{ $decimal($v['nuevo']) }} {{ $v['unidad'] }}
            @endif</li>
            @endforeach
            @foreach ($fila['comparaciones'] as $c)
                <li>{{ $r['alternativas'][$c['id_a']]['nombre'] }} − {{ $r['alternativas'][$c['id_b']]['nombre'] }}
                    @if ($pdf) · VAN incremental {{ $importe($c['van'] ?? null) }} @endif · Δ VPC {{ $importe($c['diferencia_vpc']) }} · Δ CAUE {{ $importe($c['diferencia_caue']) }} · {{ $c['criterio'] }}</li>
            @endforeach</ul>
        @endforeach
    @endif
</section>
