@if($paginator->hasPages())
    <nav class="pagination" aria-label="{{ $label }} pagination">
        <span>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}</span>
        <div>
            @if($paginator->previousPageUrl())
                <a class="button button-outline" rel="prev" href="{{ $paginator->previousPageUrl() }}">{{ __('trainer.pagination.previous') }}</a>
            @endif
            @if($paginator->nextPageUrl())
                <a class="button button-outline" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('trainer.pagination.next') }}</a>
            @endif
        </div>
    </nav>
@endif
