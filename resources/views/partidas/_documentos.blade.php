<section>
    <h3>{{ ($documentosEnPanel ?? false) ? 'Documentos adjuntos' : 'Documentos de la partida' }}</h3>
    <p class="muted">Para contabilizar, adjunte al menos un respaldo digital verificable. Si hay un error, seleccione de nuevo los archivos locales.</p>
    @if($documentosEnPanel ?? false)
    <button type="button" class="button secondary" data-agregar-documento>Agregar respaldo</button>
    @endif
    <div data-documentos-partida>
        @foreach($documentosPrevios as $indiceDocumento => $datosDocumento)
            @include('partidas._documento', ['prefijo' => "documentos[$indiceDocumento]", 'quitable' => true, 'modoFijo' => $documentosEnPanel ?? false])
        @endforeach
    </div>
    @unless($documentosEnPanel ?? false)
    <button type="button" class="button secondary" data-agregar-documento>Agregar respaldo</button>
    @endunless
    <template data-documento-plantilla>
        @include('partidas._documento', ['prefijo' => 'documentos[__INDEX__]', 'datosDocumento' => [], 'quitable' => true, 'modoInicial' => ($documentosEnPanel ?? false) ? 'nuevo' : 'existente', 'modoFijo' => $documentosEnPanel ?? false])
    </template>
</section>
