{{--
    The bell, shared by the three signed-in headers.

    It carries the number of rows this reader has not opened yet, read from the
    reader's own relation, so the count is theirs alone. The number is what
    makes the notice hard to miss: a bell with no badge is easy to stop seeing.

    $guard  the guard this area signs its readers in with
    $route  the route name of this area's notifications page
--}}
@php
    $reader = auth($guard)->user();
    $unread = $reader ? $reader->unreadNotifications()->count() : 0;
    $label = $unread > 0
        ? __('notifications.page.bell_count', ['count' => $unread])
        : __('notifications.page.bell');
@endphp

@if ($reader)
    <a class="notification-bell" href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
        </svg>
        @if ($unread > 0)
            <span class="notification-bell__count" aria-hidden="true">{{ $unread }}</span>
        @endif
    </a>
@endif
