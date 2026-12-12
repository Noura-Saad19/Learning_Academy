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
            aria-label="{{ $filter['label'] }}"{{ ($native ?? false) ? ' data-native-select' : '' }}{{ isset($style) ? ' style="'.$style.'"' : '' }}>
        <option value="">{{ $filter['all'] }}</option>
        @foreach($filter['options'] as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @if((string) $filter['value'] === (string) $optionValue) selected @endif>{{ $optionLabel }}</option>
        @endforeach
    </select>
@endforeach
