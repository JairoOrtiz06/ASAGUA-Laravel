@if($cierre === null || $borrador->fecha->toDateString() > $cierre)
    <a class="button secondary" href="{{ route('partidas.borradores.edit', $borrador) }}">Editar</a>
    <form class="inline" action="{{ route('partidas.borradores.post', $borrador) }}" method="POST">
        @csrf
        <button class="button success" type="submit">Contabilizar</button>
    </form>
    <form class="inline" action="{{ route('partidas.borradores.destroy', $borrador) }}" method="POST" onsubmit="return confirm('¿Eliminar este borrador?')">
        @csrf
        @method('DELETE')
        <button class="button warning" type="submit">Eliminar</button>
    </form>
@else
    <span class="muted">Período cerrado</span>
@endif
