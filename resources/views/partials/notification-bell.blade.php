{{--
    The bell, shared by the three signed-in headers.

    It carries the number of rows this reader has not opened yet, read from the
    reader's own relation, so the count is theirs alone. The number is what
    makes the notice hard to miss: a bell with no badge is easy to stop seeing.

    Clicking it opens the newest notices in a panel rather than leaving the page
    (public/js/notification-menu.js). The bell is still an ordinary link to the
    reader's notifications page, so without the script it goes there, and the
    panel's last line goes there too.

    $guard  the guard this area signs its readers in with
    $route  the route name of this area's notifications page
--}}
@php
    $reader = auth($guard)->user();
    $unread = $reader ? $reader->unreadNotifications()->count() : 0;
    $label = $unread > 0
        ? __('notifications.page.bell_count', ['count' => $unread])
        : __('notifications.page.bell');

    // The newest few, which is what the panel shows. The page itself pages
    // through the rest.
    $recent = $reader ? $reader->notifications()->latest()->limit(6)->get() : collect();
    $panelId = 'notification-panel-'.$guard;
@endphp

@if ($reader)
    <div class="notification-menu" data-notification-menu>
        <a class="notification-bell" href="{{ route($route) }}"
           data-notification-toggle aria-expanded="false" aria-controls="{{ $panelId }}"
           title="{{ $label }}" aria-label="{{ $label }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
            </svg>
            @if ($unread > 0)
                <span class="notification-bell__count" aria-hidden="true">{{ $unread }}</span>
            @endif
        </a>

        <div class="notification-panel" id="{{ $panelId }}" data-notification-panel hidden>
            <p class="notification-panel__head">
                <span class="notification-panel__title">{{ __('notifications.page.title') }}</span>
                @if ($unread > 0)
                    <span class="notification-panel__unread">{{ __('notifications.page.unread_count', ['count' => $unread]) }}</span>
                @endif
            </p>

            @if ($recent->isEmpty())
                <p class="notification-panel__empty">{{ __('notifications.page.empty_short') }}</p>
            @else
                <ul class="notification-panel__list">
                    @foreach ($recent as $notification)
                        @php($isNew = $notification->read_at === null)
                        <li class="notification-panel__item {{ $isNew ? 'is-new' : '' }}">
                            <a class="notification-panel__link" href="{{ $notification->data['url'] ?? route('front.homepage') }}">
                                <span class="notification-panel__notice">{{ \App\Support\NotificationTitle::of($notification) }}</span>
                                <time class="notification-panel__time" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}
                                </time>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <a class="notification-panel__all" href="{{ route($route) }}">{{ __('notifications.page.show_all') }}</a>
        </div>
    </div>

    <script src="{{ asset('js/notification-menu.js') }}" defer></script>
@endif
