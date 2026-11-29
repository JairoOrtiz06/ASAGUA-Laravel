<tr><td>@if ($pdf){{ $periodoMovimiento === null ? 'Fuera del flujo' : 'Período '.$periodoMovimiento }}<br>@endif{{ $fecha($m['fecha']) }}</td>
    <td>{{ $m['origen'] }} · @unless ($pdf){{ $r['origenes'][$m['origen']]['nombre'] }} · @endunless {{ $m['estado'] }} · {{ $m['observado']?'observado':'proyectado' }}</td>
    <td>{{ $importe($m['monto']) }} @if ($pdf) · {{ $m['direccion'] }} @endif</td>
    <td>{{ $m['motivo'] ?? 'Incluido' }} · {{ \App\Models\IngenieriaEconomica\Concepto::NATURALEZAS[$m['naturaleza']] }}</td></tr>
