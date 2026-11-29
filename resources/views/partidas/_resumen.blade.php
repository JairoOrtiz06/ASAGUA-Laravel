<aside class="alert" data-resumen-partida @unless($resumenAlPie ?? false) style="position:sticky;top:0;z-index:1" @endunless aria-label="Resumen de partida">
    <div>Total Debe <strong data-total-debe>$0.00</strong> · Total Haber <strong data-total-haber>$0.00</strong> · Diferencia <strong data-diferencia>$0.00</strong></div>
    <div role="status"><strong data-estado>Incompleta</strong> <span data-mensaje></span></div>
    <p data-cambio-lado role="status"></p>
</aside>
