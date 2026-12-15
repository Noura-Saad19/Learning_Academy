@php
    // The bar carries a free-text search and, on the lists that have them, one
    // select per filterable column. Clear is offered whenever either is in use,
    // and it drops both: one button that returns the whole list.
    $filters = $filters ?? [];
    $filtered = $search !== '' || \App\Support\ListFilters::any($filters);
@endphp
<form class="filter-bar mb-3" data-list-form method="get" action="{{ route($route) }}">
    @foreach($scope ?? [] as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    {{-- The order the admin chose travels with the search, so narrowing a
         sorted list keeps its order. --}}
    @if (($sort ?? '') !== '')
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
    @endif
    <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}" maxlength="100"
           placeholder="{{ $label }}" aria-label="{{ $label }}">
    @include('shared.filter-selects', ['filters' => $filters])
    {{-- The magnifier and Clear travel together when the bar wraps, so the
         search button is never left on a line of its own. --}}
    <span class="filter-actions">
        @include('admin.inc.search-button')
        {{-- Clear sits in the bar only while the bar is doing something, and it
             drops the search and every filter at once. --}}
        <a class="btn btn-outline-secondary filter-control" data-list-link data-list-clear{{ $filtered ? '' : ' hidden' }}
           href="{{ route($route, $scope ?? []) }}">{{ __('common.clear') }}</a>
        {{-- The list as a file. The link carries what the bar is showing, so
             the file and the screen hold the same rows. --}}
        @isset($export)
            <a class="btn btn-outline-secondary filter-control" data-list-export href="{{ $export }}">
                {{ __('admin.exports.button') }}
            </a>
        @endisset
    </span>
</form>
