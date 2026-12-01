@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación">
        <div class="asagua-paginacion">
            @if ($paginator->firstItem())
                <p class="asagua-paginacion-resumen">
                    Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
                </p>
            @endif
            <p class="asagua-paginacion-resumen-movil">
                Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}
            </p>
            <div class="asagua-paginacion-enlaces" role="group" aria-label="Páginas">
                @if ($paginator->onFirstPage())
                    <span class="asagua-paginacion-control" aria-disabled="true">Anterior</span>
                @else
                    <a class="asagua-paginacion-control" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">Anterior</a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="asagua-paginacion-separador" aria-hidden="true">{{ $element }}</span>
                    @elseif (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="asagua-paginacion-pagina" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="asagua-paginacion-pagina" href="{{ $url }}" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a class="asagua-paginacion-control" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Página siguiente">Siguiente</a>
                @else
                    <span class="asagua-paginacion-control" aria-disabled="true">Siguiente</span>
                @endif
            </div>
        </div>
    </nav>
@endif
