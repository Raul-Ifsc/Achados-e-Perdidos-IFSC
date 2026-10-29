@if ($paginator->hasPages())
<nav class="pagination" role="navigation" aria-label="Paginação">
  <div class="pagination__info">
    Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}
  </div>

  <ul class="pagination__list">
    @if ($paginator->onFirstPage())
      <li class="disabled" aria-disabled="true"><span>‹ Anterior</span></li>
    @else
      <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a></li>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <li class="disabled" aria-disabled="true"><span>{{ $element }}</span></li>
      @endif

      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <li class="active" aria-current="page"><span>{{ $page }}</span></li>
          @else
            <li><a href="{{ $url }}">{{ $page }}</a></li>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima ›</a></li>
    @else
      <li class="disabled" aria-disabled="true"><span>Próxima ›</span></li>
    @endif
  </ul>
</nav>
@endif
