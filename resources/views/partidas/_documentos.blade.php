<section class="partida-documentos-seccion">
    <div class="partida-seccion-titulo partida-documentos-titulo">
        <div>
            <span class="partida-seccion-kicker">Verificación</span>
            <h3>{{ ($documentosEnPanel ?? false) ? 'Documentos adjuntos' : 'Documentos de la partida' }}</h3>
        </div>
    </div>
    <p class="partida-seccion-descripcion">Adjunte al menos un respaldo digital verificable antes de contabilizar.</p>
    @if($documentosEnPanel ?? false)
    <div class="partida-documentos-agregar">
        <button type="button" class="button secondary" data-agregar-documento>＋ Agregar respaldo</button>
    </div>
    @endif
    <div data-documentos-partida>
        @foreach($documentosPrevios as $indiceDocumento => $datosDocumento)
            @include('partidas._documento', ['prefijo' => "documentos[$indiceDocumento]", 'quitable' => true, 'modoFijo' => $documentosEnPanel ?? false])
        @endforeach
    </div>
    @unless($documentosEnPanel ?? false)
    <div class="partida-documentos-agregar">
        <button type="button" class="button secondary" data-agregar-documento>＋ Agregar respaldo</button>
    </div>
    @endunless
    <template data-documento-plantilla>
        @include('partidas._documento', ['prefijo' => 'documentos[__INDEX__]', 'datosDocumento' => [], 'quitable' => true, 'modoInicial' => ($documentosEnPanel ?? false) ? 'nuevo' : 'existente', 'modoFijo' => $documentosEnPanel ?? false])
    </template>
</section>
