{{--
    One select per filterable column.

    The first answer is always "all of them", so an untouched bar reads as
    unfiltered, and the chosen one is selected again after the page is redrawn.
    Every filter is defined by the controller that owns the list, which is also
    where the value is checked, so a value the page does not offer never
    reaches here or the query.
--}}
@foreach($filters ?? [] as $filter)
    <select class="{{ ($class ?? 'form-select filter-select') }} filter-control" name="{{ $filter['name'] }}"
            aria-label="{{ $filter['label'] }}"{{ ($native ?? false) ? ' data-native-select' : '' }}{{ isset($style) ? ' style="'.$style.'"' : '' }}
            {{-- A filter whose answers come from a table can be searched. The
                 page still prints every option, so the bar works without
                 JavaScript; the endpoint only narrows what is on offer. --}}
            @if (! empty($filter['search'])) data-searchable data-search-url="{{ $filter['search'] }}" @if (! empty($filter['search_params'])) data-search-params="{{ $filter['search_params'] }}" @endif @endif>
        <option value="">{{ $filter['all'] }}</option>
        @foreach($filter['options'] as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @if((string) $filter['value'] === (string) $optionValue) selected @endif>{{ $optionLabel }}</option>
        @endforeach
    </select>
@endforeach
