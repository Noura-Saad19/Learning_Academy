{{--
    The same columns, offered as chips on a phone.

    Below 640px a row becomes a card and the table's header row goes away with
    it, so the sort controls have to live somewhere else or a phone could not
    sort at all. The chips say which column is sorted and which way.

    columns  key => label, the sortable columns in the order the table shows them
    sort     the column being sorted, '' when none
    dir      asc or desc
--}}
<div class="sort-chips" role="group" aria-label="{{ __('common.sort.label') }}">
    <span class="sort-chips-label">{{ __('common.sort.label') }}</span>
    @foreach ($columns as $key => $label)
        @php
            $sorted = $sort === $key;
            $next = $sorted && $dir === \App\Support\ListSort::ASC ? \App\Support\ListSort::DESC : \App\Support\ListSort::ASC;
        @endphp
        <a class="sort-chip {{ $sorted ? 'is-on' : '' }}" data-list-link
           href="{{ \App\Support\ListSort::link($key, $sort, $dir) }}"
           @if($sorted) aria-current="true" @endif>
            {{ $label }}
            <span class="sort-chip-arrow" aria-hidden="true">{{ $sorted ? ($dir === \App\Support\ListSort::ASC ? '↑' : '↓') : '↕' }}</span>
            <span class="visually-hidden">
                {{ $next === \App\Support\ListSort::ASC
                    ? __('common.sort.ascending', ['column' => $label])
                    : __('common.sort.descending', ['column' => $label]) }}
            </span>
        </a>
    @endforeach
</div>
