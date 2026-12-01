@if($paginas->hasPages())
    <nav class="auditoria-paginacion" aria-label="{{ $etiqueta }}">
        <span class="muted">Página {{ $paginas->currentPage() }} de {{ $paginas->lastPage() }} · {{ $paginas->total() }} registros</span>
        <div class="actions">
            @if($paginas->previousPageUrl())
                <a class="button secondary" href="{{ $paginas->previousPageUrl() }}">Anterior</a>
            @endif
            @if($paginas->nextPageUrl())
                <a class="button secondary" href="{{ $paginas->nextPageUrl() }}">Siguiente</a>
            @endif
        </div>
    </nav>
@endif
