{{--
    The trail at the top of a dashboard page.

    Every step that leads somewhere is a link: the section, the list it belongs
    to, the parent record. Only the page being read is plain text, marked with
    aria-current so a screen reader says which one it is instead of reading a
    list of links that all sound the same.

    $trail  array of ['label' => string, 'url' => string|null]. The last one is
            the page itself and carries no url.
--}}
@php
    $trail = $trail ?? [];
    $last = count($trail) - 1;
@endphp

@if ($trail !== [])
    <nav class="admin-breadcrumb" aria-label="{{ __('admin.breadcrumb.label') }}">
        <ol>
            @foreach ($trail as $index => $step)
                <li>
                    @if ($index === $last)
                        <span aria-current="page">{{ $step['label'] }}</span>
                    @elseif (! empty($step['url']))
                        <a href="{{ $step['url'] }}">{{ $step['label'] }}</a>
                    @else
                        <span>{{ $step['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
