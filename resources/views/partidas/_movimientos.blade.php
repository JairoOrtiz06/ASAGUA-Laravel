@unless($resumenAlPie ?? false)
    @include('partidas._resumen')
@endunless
<div class="partida-seccion-titulo">
    <div>
        <span class="partida-seccion-kicker">Asientos</span>
        <h3>Movimientos contables</h3>
    </div>
    <span class="partida-seccion-ayuda">Debe y Haber deben cuadrar</span>
</div>
<p class="partida-seccion-descripcion">Seleccione una cuenta auxiliar por movimiento. Al ingresar un importe, el lado opuesto se ajustará automáticamente.</p>
@if($resumenAlPie ?? false)
    <button type="button" class="button secondary" data-agregar-movimiento>＋ Agregar movimiento</button>
@endif
<div class="table-wrap partida-tabla-movimientos" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table role="table" aria-label="Movimientos">
        <thead role="rowgroup"><tr role="row"><th scope="col">Cuenta</th><th scope="col">Descripción</th><th scope="col">Debe</th><th scope="col">Haber</th><th scope="col">Acciones</th></tr></thead>
        <tbody role="rowgroup" data-movimientos>
            @foreach($movimientos as $index => $detalle)
                @include('partidas._detalle-row')
            @endforeach
        </tbody>
    </table>
</div>
@unless($resumenAlPie ?? false)
    <button type="button" class="button secondary" data-agregar-movimiento>＋ Agregar movimiento</button>
@endunless
<template data-movimiento-plantilla>
    @include('partidas._detalle-row', ['index' => '__INDEX__', 'detalle' => []])
</template>
@if($resumenAlPie ?? false)
    @include('partidas._resumen')
@endif
