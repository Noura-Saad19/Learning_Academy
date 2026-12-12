<form class="filter-bar mb-3" data-list-form method="get" action="{{ route($route) }}">
    @foreach($scope ?? [] as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <input class="form-control" type="search" name="q" value="{{ $search }}" maxlength="100"
           placeholder="{{ $label }}" aria-label="{{ $label }}">
    <button class="btn btn-sm btn-primary" type="submit">Search</button>
    <a class="btn btn-sm btn-outline-secondary" data-list-link data-list-clear @if($search === '') hidden @endif
       href="{{ route($route, $scope ?? []) }}">Clear</a>
</form>
