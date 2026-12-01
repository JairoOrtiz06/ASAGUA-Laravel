@php
    $modo = $datosDocumento['modo_documento'] ?? (empty($datosDocumento['id_documento']) ? ($modoInicial ?? 'ninguno') : 'existente');
    $modoFijo = $modoFijo ?? false;
    $guardado = $modoFijo && $modo === 'existente' ? $documentos->firstWhere('id_documento', $datosDocumento['id_documento'] ?? null) : null;
    if ($modoFijo) {
        $modo = $guardado ? 'existente' : 'nuevo';
    }
    $nuevo = $datosDocumento['documento_nuevo'] ?? [];
@endphp
<div data-documento>
    @if($modoFijo)
        <input type="hidden" data-modo name="{{ $prefijo }}[modo_documento]" value="{{ $modo }}">
        @if($guardado)
            <input type="hidden" name="{{ $prefijo }}[id_documento]" value="{{ $guardado->id_documento }}">
            <p>{{ $guardado->nombre_documento }} — {{ $guardado->tipo_documento }}</p>
        @endif
    @else
    <label>Respaldo
        <select data-modo name="{{ $prefijo }}[modo_documento]">
            <option value="ninguno" @selected($modo === 'ninguno')>Sin documento</option>
            <option value="existente" @selected($modo === 'existente')>Usar existente</option>
            <option value="nuevo" @selected($modo === 'nuevo')>Registrar nuevo</option>
        </select>
    </label>
    <fieldset data-grupo="existente" @disabled($modo !== 'existente') @if($modo !== 'existente') hidden @endif>
        <legend>Documento existente</legend>
        <select name="{{ $prefijo }}[id_documento]" data-existente aria-label="Documento existente">
            <option value="">Seleccione un documento</option>
            @foreach($documentos as $documento)
                <option value="{{ $documento->id_documento }}" data-preview="{{ route('documentos.preview', $documento) }}"
                        @selected((string) ($datosDocumento['id_documento'] ?? '') === (string) $documento->id_documento)>
                    {{ $documento->nombre_documento }} — {{ $documento->tipo_documento }}{{ $documento->archivo_sha256 ? '' : ' · sin verificación digital' }}
                </option>
            @endforeach
        </select>
    </fieldset>
    @endif
    @unless($guardado)
    <fieldset data-grupo="nuevo" @disabled($modo !== 'nuevo') @if($modo !== 'nuevo') hidden @endif>
        <legend>Nuevo documento</legend>
        <label>Nombre <input name="{{ $prefijo }}[documento_nuevo][nombre_documento]" value="{{ $nuevo['nombre_documento'] ?? '' }}" maxlength="255" data-nombre></label>
        <label>Tipo documental <input name="{{ $prefijo }}[documento_nuevo][tipo_documento]" value="{{ $nuevo['tipo_documento'] ?? '' }}" maxlength="50" data-tipo></label>
        @unless($modoFijo)
            <label>Fecha y hora <input type="datetime-local" name="{{ $prefijo }}[documento_nuevo][fecha_creacion]" value="{{ $nuevo['fecha_creacion'] ?? '' }}"></label>
            <label>Descripción <textarea name="{{ $prefijo }}[documento_nuevo][descripcion]" rows="2" maxlength="2000">{{ $nuevo['descripcion'] ?? '' }}</textarea></label>
        @endunless
        <label>Adjunto PDF, JPG o PNG (hasta 40 MB)
            <input type="file" name="{{ $prefijo }}[documento_nuevo][archivo]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-archivo>
        </label>
        <input type="hidden" name="{{ $prefijo }}[documento_nuevo][espera_archivo]" value="0" data-espera-archivo>
        <button type="button" class="button secondary" data-quitar-archivo>Quitar archivo</button>
    </fieldset>
    @endunless
    <div class="partida-documento-acciones">
        @include('partidas._preview', ['previewUrl' => $guardado ? route('documentos.preview', $guardado) : null])
        @if($quitable ?? false)
            <button type="button" class="button warning" data-quitar-documento>Quitar respaldo</button>
        @endif
    </div>
</div>
