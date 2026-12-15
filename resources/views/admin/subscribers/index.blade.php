@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.subscribers.title') }}</h1>
            <p class="page-sub">{{ __('admin.subscribers.subtitle', ['count' => number_format($total)]) }}</p>
        </div>
    </div>

    {{-- Said on the page, not only in the pull request: the list is real and the
         sending is not built, and a button that looks like a send would be a
         lie about what this screen does. --}}
    <div class="alert alert-info" role="note">{{ __('admin.subscribers.not_sending') }}</div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.subscribers.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.subscribers.search_placeholder') }}"
                   aria-label="{{ __('admin.subscribers.search_placeholder') }}">
            <span class="filter-actions">
                @include('admin.inc.search-button')
                <a class="btn btn-outline-secondary filter-control"
                   href="{{ route('admin.subscribers.export', array_filter(['q' => $search], fn ($value) => $value !== '')) }}">
                    {{ __('admin.subscribers.export') }}
                </a>
            </span>
        </form>
    </div>

    @if ($matched !== null)
        <p class="small">{{ __('admin.subscribers.count_matched', ['matched' => number_format($matched), 'count' => number_format($scopeCount)]) }}</p>
    @endif

    <section class="panel">
        @if ($subscribers->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.subscribers.empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <colgroup>
                        <col style="width: 60%">
                        <col style="width: 25%">
                        <col style="width: 15%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.subscribers.th_email') }}</th>
                        <th scope="col">{{ __('admin.subscribers.th_subscribed_at') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($subscribers as $subscriber)
                        <tr>
                            <td data-label="{{ __('admin.subscribers.th_email') }}" dir="ltr">{{ $subscriber->email }}</td>
                            <td data-label="{{ __('admin.subscribers.th_subscribed_at') }}">
                                {{ $subscriber->created_at?->format('Y-m-d') }}
                            </td>
                            <td data-label="{{ __('common.actions') }}">
                                <form method="POST" action="{{ route('admin.subscribers.destroy', $subscriber->id) }}"
                                      onsubmit="return confirm('{{ __('admin.subscribers.confirm_remove') }}');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger" type="submit">
                                        {{ __('admin.subscribers.remove') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $subscribers])
        @endif
    </section>
@endsection
