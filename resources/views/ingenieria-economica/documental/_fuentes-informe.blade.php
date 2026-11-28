@use('App\Models\IngenieriaEconomica\EvidenciaDocumental')
@use('App\Models\IngenieriaEconomica\VinculoDocumental')

    <h3>Fuentes y evidencias</h3>
    @forelse ($informe['evidencias'] as $doc)
        <p><strong>Evidencia #{{ $doc['id'] }} · {{ $doc['titulo'] }}</strong> · {{ EvidenciaDocumental::TIPOS[$doc['tipo']] }} · {{ $fecha($doc['fecha']) }}</p>
        <p>{{ $doc['procedencia'] }} · {{ EvidenciaDocumental::CALIDADES[$doc['calidad']] }} · {{ EvidenciaDocumental::ESTADOS[$doc['estado']] }}.</p>
        @if ($doc['observaciones'])<p class="description">{{ $doc['observaciones'] }}</p>@endif
        <ul>@foreach ($doc['vinculos'] as $v)
            <li>{{ VinculoDocumental::TIPOS[$v['tipo']] }} #{{ $v['destino_id'] }} · {{ $v['etiqueta'] }}.
                @if ($v['conciliacion']) {{ VinculoDocumental::CONCILIACIONES[$v['conciliacion']] }}. @endif
                @include('ingenieria-economica.documental._referencia',['ref'=>$v['referencia'],'contable'=>$v['conciliacion'] !== null])
                <div class="description">{{ $v['nota'] }}</div></li>
        @endforeach</ul>
    @empty
        <p>No hay evidencias del expediente vinculadas al alcance de esta versión.</p>
    @endforelse
    <p>Las citas de conceptos y activos se conservan con el estado original del dato. Una evidencia validada respalda su procedencia. La estimación conserva su clasificación.</p>
