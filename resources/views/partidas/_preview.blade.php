<div data-preview-panel @if($abrirVistaPrevia ?? false) data-preview-auto @endif @if(isset($previewUrl)) data-preview-url="{{ $previewUrl }}" @endif>
    <button type="button" class="button secondary" data-ver-preview @if(!isset($previewUrl)) hidden @endif aria-expanded="false">Vista previa</button>
    <div data-preview-cuerpo hidden>
        <p data-preview-estado role="status"></p>
        <div data-preview-contenido></div>
    </div>
</div>
