<section class="section">
    <h3>{{ $pdf ? '10. Anexos técnicos' : 'Anexos · Flujos y memoria de cálculo' }}</h3>
    <p>FC = beneficios − costos. VAN = Σ FCₜ × P/F. P/F = (1+i)⁻ᵗ. VPC = Σ costosₜ × P/F. CAUE = VPC × A/P anual.
        RCB divide beneficios presentes entre costos presentes cuando aplica.</p>
    @if ($pdf)@include('ingenieria-economica.documental._origenes-informe')@endif
    @foreach ($r['alternativas'] as $a)
        <h4>{{ $a['nombre'] }}</h4>
        <p>Factor A/P {{ $decimal($a['indicadores']['factor_ap']) }} · VP de beneficios {{ $importe($a['indicadores']['vp_beneficios']) }} {{ $moneda }}.</p>
        <div class="table-wrap @unless ($pdf) tabla-financiera-anexo @endunless"><table class="{{ $pdf ? 'memoria' : '' }}">
            <thead><tr><th>Período</th><th>Cierre</th><th>{{ $r['perspectiva'] === 'economica' ? 'Beneficios y ahorros' : 'Entradas' }}</th><th>Costos</th><th>Flujo neto</th><th @if ($pdf) style="width:18%" @endif>P/F</th><th>VP</th></tr></thead>
            <tbody>@foreach ($a['periodos'] as $n=>$p)
                <tr><th scope="row">{{ $n }}</th><td>{{ $fecha($p['hasta']) }}</td><td>{{ $importe($p['beneficios']) }}</td><td>{{ $importe($p['costos']) }}</td>
                    <td>{{ $importe($p['neto']) }}</td><td class="{{ $pdf ? 'numero' : '' }}">{{ $decimal($p['factor']) }}</td><td>{{ $importe($p['vp']) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <h4>Movimientos · {{ $a['nombre'] }}</h4>
        <div class="table-wrap @unless ($pdf) tabla-financiera-anexo @endunless"><table class="{{ $pdf ? 'memoria' : '' }}">
            <thead><tr><th>{{ $pdf ? 'Período / fecha original' : 'Fecha original' }}</th><th>Origen y estado</th><th>Importe</th><th>Tratamiento</th></tr></thead>
            <tbody>
                @foreach ($a['periodos'] as $numeroPeriodo => $p)
                    @foreach ($p['movimientos'] as $m)
                        @include('ingenieria-economica.documental._movimiento', ['periodoMovimiento' => $numeroPeriodo])
                    @endforeach
                @endforeach
                @foreach ($a['excluidos'] as $m)
                    @include('ingenieria-economica.documental._movimiento', ['periodoMovimiento' => null])
                @endforeach
            </tbody>
        </table></div>
    @endforeach
    @foreach ($r['comparaciones'] as $c)
        <h4>Memoria incremental · {{ $r['alternativas'][$c['id_a']]['nombre'] }} − {{ $r['alternativas'][$c['id_b']]['nombre'] }}</h4>
        <div class="table-wrap @unless ($pdf) tabla-financiera-anexo @endunless"><table class="{{ $pdf ? 'memoria' : '' }}">
            <thead><tr><th>Período</th><th>Cierre</th><th>Propio A</th><th>Propio B</th><th>Δ neto</th><th @if ($pdf) style="width:18%" @endif>P/F</th><th>VP incremental</th></tr></thead>
            <tbody>@foreach ($c['periodos'] as $n=>$p)
                <tr><th scope="row">{{ $n }}</th><td>{{ $fecha($p['hasta']) }}</td><td>{{ $importe($p['a']) }}</td><td>{{ $importe($p['b']) }}</td>
                    <td>{{ $importe($p['neto']) }}</td><td class="{{ $pdf ? 'numero' : '' }}">{{ $decimal($p['factor']) }}</td><td>{{ $importe($p['vp']) }}</td></tr>
            @endforeach</tbody>
        </table></div>
    @endforeach
    @unless ($pdf)@include('ingenieria-economica.documental._origenes-informe')@endunless
</section>
