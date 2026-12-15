{{--
    One sortable column header.

    The arrows are quiet until the column is the one being sorted, so a table
    of six columns does not read as six controls. The whole header is the link,
    which is what a reader aims at anyway, and aria-sort says which column the
    table is ordered by.

    key    the name the address uses for this column
    label  the words the column already shows
    sort   the column being sorted, '' when none
    dir    asc or desc
    class  extra classes for the cell, such as text-end
--}}
@php
    $sorted = $sort === $key;
    $state = $sorted ? ($dir === \App\Support\ListSort::DESC ? 'descending' : 'ascending') : 'none';
    $next = $sorted && $dir === \App\Support\ListSort::ASC ? \App\Support\ListSort::DESC : \App\Support\ListSort::ASC;
@endphp
<th scope="col" class="{{ $class ?? '' }}" aria-sort="{{ $state }}">
    <a class="sort-link" data-list-link href="{{ \App\Support\ListSort::link($key, $sort, $dir) }}">
        <span>{{ $label }}</span>
        <span class="sort-arrows" aria-hidden="true">
            <i class="sort-arrow sort-arrow--up"></i>
            <i class="sort-arrow sort-arrow--down"></i>
        </span>
        <span class="visually-hidden">
            {{ $next === \App\Support\ListSort::ASC
                ? __('common.sort.ascending', ['column' => $label])
                : __('common.sort.descending', ['column' => $label]) }}
        </span>
    </a>
</th>
