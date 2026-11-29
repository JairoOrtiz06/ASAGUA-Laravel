<div>
    <a href="{{ route('documentos.show', $documento) }}">{{ $documento->nombre_documento }}</a>
    <span>{{ $documento->tipo_documento }}{{ $documento->archivo_sha256 ? '' : ' · sin verificación digital' }}</span>
    @include('partidas._preview', ['previewUrl' => route('documentos.preview', $documento)])
</div>
