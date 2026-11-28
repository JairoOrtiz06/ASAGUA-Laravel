<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Informe de evaluación económica · ASAGUA</title>
    <style>
        @page { margin: 53pt 47pt 54pt; }
        body { margin: 0; font: 9.4pt "DejaVu Sans", sans-serif; color: #263747; line-height: 1.42; }
        h1, h2, h3, h4 { color: #15344d; page-break-after: avoid; word-wrap: break-word; }
        h1 { font-size: 32pt; line-height: 1.13; margin: 22pt 0; }
        h2 { font-size: 19pt; line-height: 1.2; }
        h3 { font-size: 14pt; margin: 19pt 0 7pt; border-bottom: 0.7pt solid #c8d6de; padding-bottom: 4pt; }
        h4 { font-size: 10pt; margin: 13pt 0 4pt; }
        p, li { word-wrap: break-word; orphans: 2; widows: 2; }
        p { margin: 5pt 0 8pt; }
        ul { margin: 5pt 0 9pt; padding-left: 16pt; }
        .description { white-space: pre-line; word-wrap: break-word; }
        .portada { padding-top: 87pt; }
        .cuerpo { page-break-before: always; }
        .marca { border-top: 4pt solid #376a76; padding-top: 12pt; color: #31596b; font-weight: bold; }
        .proyecto { color: #31596b; margin-bottom: 14pt; font-size: 20pt; }
        .estado { display: inline-block; padding: 4pt 8pt; background: #e7f0f0; color: #194f50; font-weight: bold; }
        .preliminar, .pendiente, .revision { background: #f5eee2; color: #694619; }
        .metadatos { margin-top: 20pt; }
        .metadatos th { width: 29%; background: #f0f4f6; }
        .ficha { border-left: 2pt solid #376a76; background: #eff4f5; padding: 8pt 11pt; margin: 10pt 0; }
        .control { border-bottom: 0.5pt solid #d9e2e7; padding: 4pt 0; }
        .muted { color: #4b6070; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8pt; margin: 5pt 0 11pt; }
        thead { display: table-header-group; }
        th, td { text-align: left; border-bottom: 0.55pt solid #d4dfe6; padding: 5pt; vertical-align: top; word-wrap: break-word; }
        thead th { background: #e7eff3; color: #15344d; }
        tbody tr:nth-child(even) { background: #f5f8fa; }
        tr { page-break-inside: avoid; }
        .memoria td, .memoria th { padding: 3pt 4pt; }
        .numero { text-align: right; }
        .barra { display: inline-block; height: 6pt; background: #376a76; }
        .barra.negativa { background: #8c6045; }
        .inicio-tabla { page-break-after: avoid; }
    </style>
</head>
<body>
@php
    use App\Models\IngenieriaEconomica\Evaluacion;
    use App\Services\IngenieriaEconomica\DecimalFinanciero;
    use App\Services\IngenieriaEconomica\MemoriaCalculoService;
    use App\Services\IngenieriaEconomica\PresentacionInformeEconomico as Formato;
    use Brick\Math\BigDecimal;

    $pdf = true;
    $r = $informe['evaluacion'];
    $memoria = app(MemoriaCalculoService::class);
    $e = $r['escenario'];
    $calidad = $informe['calidad'];
    $moneda = $r['moneda'];
    $lectura = app(Formato::class)->resumen($informe);
    $perspectiva = Evaluacion::PERSPECTIVAS_PRESENTACION[$r['perspectiva']] ?? $r['perspectiva'];
    $fecha = fn ($v) => \Carbon\CarbonImmutable::parse($v)->format('d/m/Y');
    $importe = fn ($v) => Formato::numero($v);
    $decimal = fn ($v) => $v === null ? 'No calculable' : DecimalFinanciero::mostrar(BigDecimal::of($v), 12);
    $porcentaje = fn ($v) => Formato::porcentaje($v);
    $nombres = fn (array $ids) => implode(' · ', array_map(fn ($id) => $r['alternativas'][$id]['nombre'], $ids));
    $emision = \Carbon\CarbonImmutable::parse($informe['fecha_emision'])->setTimezone('America/El_Salvador');
@endphp
<section class="portada">
    <p class="marca">UNIVERSIDAD DE EL SALVADOR · ASAGUA</p>
    <p class="muted">Ingeniería Económica</p>
    <h1>Informe de evaluación económica</h1>
    <p class="proyecto">{{ $r['proyecto']['nombre'] }}</p>
    <p>{{ $r['proyecto']['organizacion'] ?? 'Organización sin registrar' }}</p>
    <p><span class="estado {{ $informe['estado'] }}">{{ ucfirst($informe['estado']) }}</span></p>
    <table class="metadatos"><tbody>
        <tr><th scope="row">Folio de la versión</th><td>{{ $informe['folio'] }}</td></tr>
        @isset($informe['numero_version'])<tr><th scope="row">Versión del proyecto</th><td>{{ $informe['numero_version'] }}</td></tr>@endisset
        <tr><th scope="row">Emisión</th><td>{{ $emision->format('d/m/Y H:i') }} · El Salvador (UTC{{ $emision->format('P') }})</td></tr>
        <tr><th scope="row">Responsable</th><td>{{ $informe['responsable']['nombre'] }} · Usuario #{{ $informe['responsable']['id'] }}</td></tr>
        <tr><th scope="row">Evaluación guardada</th><td>#{{ $informe['evaluacion_id'] }} · {{ $fecha($informe['evaluacion_fecha']) }} · Motor {{ $r['version'] }}</td></tr>
        @if ($s = $informe['sensibilidad'])
            <tr><th scope="row">Sensibilidad</th><td>#{{ $s['id'] }} · {{ $s['nombre'] }} · Motor {{ $s['version'] }}</td></tr>
        @endif
    </tbody></table>
</section>
<main class="cuerpo">
    @include('ingenieria-economica.documental._cuerpo-pdf')
</main>
</body>
</html>
