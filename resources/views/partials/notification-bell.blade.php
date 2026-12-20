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
    $feed   the route name of this area's feed, which the panel refreshes from
--}}
@php
    $reader = auth($guard)->user();
    $unread = $reader ? $reader->unreadNotifications()->count() : 0;
    $label = $unread > 0
        ? __('notifications.page.bell_count', ['count' => $unread])
        : __('notifications.page.bell');

    // The newest few, which is what the panel shows. The page itself pages
    // through the rest.
    $recent = $reader ? $reader->notifications()->latest()->limit(\App\Support\NotificationFeed::PANEL_SIZE)->get() : collect();
    $panelId = 'notification-panel-'.$guard;

    // The action that clears everything, derived from this area's own page name,
    // so the panel offers what the page behind it offers.
    $readAllRoute = str_replace('.index', '.readAll', $route);
@endphp

@if ($reader)
    <div class="notification-menu" data-notification-menu>
        <a class="notification-bell" href="{{ route($route) }}"
           data-notification-toggle aria-expanded="false" aria-controls="{{ $panelId }}"
           title="{{ $label }}" aria-label="{{ $label }}"
           data-label-count="{{ __('notifications.page.bell_count', ['count' => ':count']) }}"
           data-label-none="{{ __('notifications.page.bell') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
            </svg>
            @if ($unread > 0)
                <span class="notification-bell__count" aria-hidden="true">{{ $unread }}</span>
            @endif
        </a>

        {{-- What the script reads: where to ask, how often, and whether push is
             configured. All of it is data, so a site without any of it keeps
             working and a site that sets the four values switches over. The
             channel is private, so the last two are what the browser signs it
             with: the address of this app's own authorisation endpoint, built
             with route() so it survives being served under a path, and the
             session's token, because that endpoint is a POST like any other. --}}
        @php($pushChannel = \App\Support\PushNotifications::enabled() ? \App\Support\PushNotifications::channelFor($reader) : null)
        <div class="notification-panel" id="{{ $panelId }}" data-notification-panel hidden
             data-notification-feed="{{ route($feed) }}"
             data-notification-interval="30000"
             @if ($pushChannel)
                 data-notification-push-key="{{ config('services.pusher.key') }}"
                 data-notification-push-cluster="{{ config('services.pusher.cluster') }}"
                 data-notification-push-channel="{{ $pushChannel }}"
                 data-notification-push-auth="{{ route('notifications.push-auth') }}"
                 data-notification-push-token="{{ csrf_token() }}"
             @endif>
            <div class="notification-panel__head">
                <span class="notification-panel__title">{{ __('notifications.page.title') }}</span>
                @if ($unread > 0)
                    {{-- The same action the page offers, put where the reader is
                         already looking. Without the script it posts and lands on
                         the page; with it the panel refreshes in place. --}}
                    <form method="post" action="{{ route($readAllRoute) }}" data-notification-read-all>
                        @csrf
                        <button type="submit" class="notification-panel__read-all">{{ __('notifications.page.mark_all_read') }}</button>
                    </form>
                @endif
            </div>

            <div class="notification-panel__body" data-notification-body>
                @include('partials.notification-panel-items', ['recent' => $recent, 'unread' => $unread])
            </div>

            <a class="notification-panel__all" href="{{ route($route) }}">{{ __('notifications.page.show_all') }}</a>
        </div>
    </div>

    <script src="{{ \App\Support\Asset::url('js/notification-menu.js') }}" defer></script>
@endif
