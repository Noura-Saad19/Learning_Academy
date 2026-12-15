{{--
    The reader's notifications, newest first, wrapped by each area's own layout.

    $notifications  the reader's rows, paginated
    $newIds         the rows that were unread when this page was opened
    $stillUnread    what is left unread on the pages this one did not show
    $readAllRoute   the route that clears the rest

    A row is one notice: what happened, which course it was about, when it
    happened, and where to go and act on it. The link is the row's own, built
    when the notice was written, so it points at a page this reader can open.

    The pager is written here rather than borrowed from one area's list: the
    three areas style their tables differently, and this page is the same page
    in all of them.
--}}
<div class="notification-actions">
    <p class="notification-actions__note">{{ __('notifications.page.read_note') }}</p>

    @if ($stillUnread > 0)
        <form method="post" action="{{ route($readAllRoute) }}">
            @csrf
            <button type="submit" class="notification-actions__button">{{ __('notifications.page.mark_all_read') }}</button>
        </form>
    @endif
</div>

@if ($notifications->isEmpty())
    <p class="notification-empty">{{ __('notifications.page.empty') }}</p>
@else
    <ul class="notification-list">
        @foreach ($notifications as $notification)
            @php
                $isNew = in_array($notification->id, $newIds, true);
            @endphp
            {{-- The badge sits on the title's own line, beside the words it
                 labels: pushed to the far end of the row it read as a mark on
                 nothing, a full card-width away from the notice it belonged to. --}}
            <li class="notification-item {{ $isNew ? 'is-new' : '' }}">
                <a class="notification-item__link" href="{{ $notification->data['url'] ?? route('front.homepage') }}">
                    <span class="notification-item__title">
                        {{ \App\Support\NotificationTitle::of($notification) }}
                        @if ($isNew)
                            <span class="notification-item__new">{{ __('notifications.page.new') }}</span>
                        @endif
                    </span>
                    <span class="notification-item__body">{{ \App\Support\NotificationTitle::bodyOf($notification) }}</span>
                    <time class="notification-item__time" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}
                    </time>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($notifications->hasPages())
        <nav class="notification-pager" aria-label="{{ __('common.extra.pagination') }}">
            @if ($notifications->onFirstPage())
                <span class="notification-pager__link is-disabled">{{ __('common.previous') }}</span>
            @else
                <a class="notification-pager__link" rel="prev" href="{{ $notifications->previousPageUrl() }}">{{ __('common.previous') }}</a>
            @endif

            <span class="notification-pager__page">{{ __('common.extra.page_of', ['page' => $notifications->currentPage(), 'pages' => $notifications->lastPage()]) }}</span>

            @if ($notifications->hasMorePages())
                <a class="notification-pager__link" rel="next" href="{{ $notifications->nextPageUrl() }}">{{ __('common.next') }}</a>
            @else
                <span class="notification-pager__link is-disabled">{{ __('common.next') }}</span>
            @endif
        </nav>
    @endif
@endif
