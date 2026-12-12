{{--
    The pager under a list.

    Every list in the trainer workspace pages: the request queue, the course
    list and a course roster. A busy trainer runs to hundreds of pages, so the
    bar cannot print every number. It shows the first and the last page, the
    pages around the one in view, and a gap where the rest are skipped, so any
    page is one or two clicks away instead of a walk through Next.

    A page number past the end of the list is corrected by the controller
    before this renders; the bar never has to draw an empty page.
--}}
@if($paginator->hasPages())
    {{-- The two jump steps are guillemets rather than words: they fit beside
         the numbers in a narrow column, and they point away from the middle.
         An Arabic page reads the other way round, so they swap. --}}
    @php($outward = app()->getLocale() === 'ar' ? '»' : '«')
    @php($inward = app()->getLocale() === 'ar' ? '«' : '»')
    <nav class="pagination" aria-label="{{ __('trainer.pagination.aria', ['label' => $label]) }}">
        {{-- The numbers stay a left-to-right run inside an Arabic page. --}}
        <p class="pagination-count">
            <bdi>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</bdi>
            {{ __('trainer.pagination.of') }}
            <bdi>{{ $paginator->total() }}</bdi>
        </p>
        <ul class="pagination-pages">
            <li class="pagination-jump">
                @if($paginator->onFirstPage())
                    <span class="page-step is-disabled" aria-disabled="true" aria-label="{{ __('trainer.pagination.first') }}" title="{{ __('trainer.pagination.first') }}"><span aria-hidden="true">{{ $outward }}</span></span>
                @else
                    <a class="page-step" rel="first" href="{{ $paginator->url(1) }}" aria-label="{{ __('trainer.pagination.first') }}" title="{{ __('trainer.pagination.first') }}"><span aria-hidden="true">{{ $outward }}</span></a>
                @endif
            </li>
            <li>
                @if($paginator->previousPageUrl())
                    <a class="page-step" rel="prev" href="{{ $paginator->previousPageUrl() }}">{{ __('trainer.pagination.previous') }}</a>
                @else
                    <span class="page-step is-disabled" aria-disabled="true">{{ __('trainer.pagination.previous') }}</span>
                @endif
            </li>
            @foreach(\App\Support\PagerWindow::pages($paginator) as $page)
                <li>
                    @if($page === \App\Support\PagerWindow::GAP)
                        <span class="page-gap" aria-hidden="true">…</span>
                    @elseif($page === $paginator->currentPage())
                        <span class="page-number is-current" aria-current="page" aria-label="{{ __('trainer.pagination.page', ['page' => $page]) }}">{{ $page }}</span>
                    @else
                        <a class="page-number" href="{{ $paginator->url($page) }}" aria-label="{{ __('trainer.pagination.page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if($paginator->nextPageUrl())
                    <a class="page-step" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('trainer.pagination.next') }}</a>
                @else
                    <span class="page-step is-disabled" aria-disabled="true">{{ __('trainer.pagination.next') }}</span>
                @endif
            </li>
            <li class="pagination-jump">
                @if($paginator->currentPage() < $paginator->lastPage())
                    <a class="page-step" rel="last" href="{{ $paginator->url($paginator->lastPage()) }}" aria-label="{{ __('trainer.pagination.last') }}" title="{{ __('trainer.pagination.last') }}"><span aria-hidden="true">{{ $inward }}</span></a>
                @else
                    <span class="page-step is-disabled" aria-disabled="true" aria-label="{{ __('trainer.pagination.last') }}" title="{{ __('trainer.pagination.last') }}"><span aria-hidden="true">{{ $inward }}</span></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
