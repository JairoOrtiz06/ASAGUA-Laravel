    <h4>Referencias originales de los datos</h4>
    @forelse ($r['origenes'] as $clave=>$origen)
        <p><strong>{{ $clave }} · {{ $origen['nombre'] }}</strong> · Importe original {{ $importe($origen['monto']) }} {{ $moneda }}.</p>
        @if ($origen['observaciones'] ?? null)<p class="description">{{ $origen['observaciones'] }}</p>@endif
        <ul>@forelse ($origen['fuentes'] as $fuente)
            <li>{{ $fecha($fuente['fecha']) }} · {{ $fuente['referencia'] }} · Importe utilizado {{ $importe($fuente['utilizado']) }}.
                Documento #{{ $fuente['id_documento'] ?? '—' }} · Detalle #{{ $fuente['id_detalle'] ?? '—' }}.
                <div class="description">{{ $fuente['justificacion'] }}</div></li>
        @empty
            <li>Sin cita vinculada en la evaluación original.</li>
        @endforelse</ul>
    @empty
        <p>Sin movimientos documentados en la evaluación original.</p>
    @endforelse
