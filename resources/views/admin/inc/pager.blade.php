{{--
    One pager for every admin list. It sits inside the results part of the
    page, so the AJAX list swaps it together with the rows, and its links
    carry the search term and the filters because every controller paginates
    with withQueryString(). It renders nothing while the list fits on a page.
--}}
@if ($rows->hasPages())
    <nav class="pager" aria-label="{{ __('common.extra.pagination') }}">
        <span class="pager-info">{{ __('common.extra.showing', ['from' => $rows->firstItem(), 'to' => $rows->lastItem(), 'total' => $rows->total()]) }}</span>

        <span class="pager-links">
            @if ($rows->onFirstPage())
                <span class="pager-btn disabled">{{ __('common.previous') }}</span>
            @else
                <a class="pager-btn" data-list-link rel="prev" href="{{ $rows->previousPageUrl() }}">{{ __('common.previous') }}</a>
            @endif

            <span class="pager-page">{{ __('common.extra.page_of', ['page' => $rows->currentPage(), 'pages' => $rows->lastPage()]) }}</span>

            @if ($rows->hasMorePages())
                <a class="pager-btn" data-list-link rel="next" href="{{ $rows->nextPageUrl() }}">{{ __('common.next') }}</a>
            @else
                <span class="pager-btn disabled">{{ __('common.next') }}</span>
            @endif
        </span>
    </nav>
@endif
