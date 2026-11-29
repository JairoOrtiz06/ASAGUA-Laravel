@unless($resumenAlPie ?? false)
    @include('partidas._resumen')
@endunless
<h3>Movimientos</h3>
<p class="muted">Al escribir un importe positivo, el otro lado de la fila se pone en cero.</p>
@if($resumenAlPie ?? false)
    <button type="button" class="button secondary" data-agregar-movimiento>＋ Agregar movimiento</button>
@endif
<div class="table-wrap partida-tabla-movimientos">
    <table>
        <thead><tr><th>Cuenta</th><th>Descripción</th><th>Debe</th><th>Haber</th><th>Acciones</th></tr></thead>
        <tbody data-movimientos>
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
