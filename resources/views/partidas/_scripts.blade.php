@php
    $manifiestoPdf = public_path('build/manifest.json');
    $visorPdf = is_file($manifiestoPdf)
        ? (json_decode(file_get_contents($manifiestoPdf), true)['resources/js/partida-pdf.js']['file'] ?? null)
        : null;
@endphp
<script src="{{ asset('js/partidas.js').'?v='.filemtime(public_path('js/partidas.js')) }}" @if($visorPdf) data-visor-pdf="{{ asset('build/'.$visorPdf) }}" @endif defer></script>
