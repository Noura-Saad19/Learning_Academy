{{--
    The notices in the bell's panel, and nothing else.

    Rendered by the page and by the feed endpoint, so the panel a reader opens
    and the panel that refreshes under them are written by the same code and
    cannot drift apart.
--}}
{{-- The unread line lives here, with the list, so the number and the notices
     it counts are refreshed together and cannot disagree. --}}
@if (($unread ?? 0) > 0)
    <p class="notification-panel__unread">{{ __('notifications.page.unread_count', ['count' => $unread]) }}</p>
@endif

@if ($recent->isEmpty())
    <p class="notification-panel__empty">{{ __('notifications.page.empty_short') }}</p>
@else
    <ul class="notification-panel__list">
        @foreach ($recent as $notification)
            @php($isNew = $notification->read_at === null)
            <li class="notification-panel__item {{ $isNew ? 'is-new' : '' }}">
                <a class="notification-panel__link" href="{{ $notification->data['url'] ?? route('front.homepage') }}">
                    {{-- dir="auto" and an isolating wrapper, as the email does:
                         a notice written in Arabic beside a Latin course name
                         otherwise reorders and reads backwards. --}}
                    <span class="notification-panel__notice" dir="auto" style="unicode-bidi: isolate;">{{ \App\Support\NotificationTitle::of($notification) }}</span>
                    {{-- The sentence under the title says who and what; it is
                         one line, cut with an ellipsis, so the panel keeps its
                         height however long the notice is. A notice with no
                         body keeps the row it always had. --}}
                    @php($noticeBody = \App\Support\NotificationTitle::bodyOf($notification))
                    @if ($noticeBody !== '')
                        <span class="notification-panel__sentence" dir="auto" style="unicode-bidi: isolate;">{{ $noticeBody }}</span>
                    @endif
                    <time class="notification-panel__time" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}
                    </time>
                </a>
            </li>
        @endforeach
    </ul>
@endif
