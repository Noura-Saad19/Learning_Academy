@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.inbox.title') }}</h1>
            <p class="page-sub">{{ __('admin.inbox.subtitle') }}</p>
        </div>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.inbox.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.inbox.search_placeholder') }}" aria-label="{{ __('admin.inbox.search_placeholder') }}">
            <select class="form-select filter-control" name="filter" aria-label="{{ __('admin.inbox.filter_all') }}">
                <option value="">{{ __('admin.inbox.filter_all') }}</option>
                <option value="unanswered" @if ($filter === 'unanswered') selected @endif>{{ __('admin.inbox.filter_unanswered') }}</option>
            </select>
            <span class="filter-actions">
                @include('admin.inc.search-button')
            </span>
        </form>
    </div>

    <section class="panel">
        @if ($messages->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.inbox.empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <colgroup>
                        <col style="width: 18%">
                        <col style="width: 40%">
                        <col style="width: 10%">
                        <col style="width: 14%">
                        <col style="width: 18%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.inbox.th_from') }}</th>
                        <th scope="col">{{ __('admin.inbox.th_message') }}</th>
                        <th scope="col">{{ __('admin.inbox.th_replies') }}</th>
                        <th scope="col">{{ __('admin.inbox.th_state') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($messages as $message)
                        <tr>
                            <td data-label="{{ __('admin.inbox.th_from') }}">
                                <bdi>{{ $message->name }}</bdi>
                                <span class="text-muted small d-block" dir="ltr">{{ $message->email }}</span>
                            </td>
                            <td data-label="{{ __('admin.inbox.th_message') }}">
                                <strong>{{ $message->subject ?: __('admin.inbox.no_subject') }}</strong>
                                <span class="text-muted small d-block">{{ \Illuminate\Support\Str::limit($message->message, 140) }}</span>
                            </td>
                            <td data-label="{{ __('admin.inbox.th_replies') }}">{{ $message->replies_count }}</td>
                            <td data-label="{{ __('admin.inbox.th_state') }}">
                                <span class="badge {{ $message->isAnswered() ? 'bg-primary' : 'bg-info text-dark' }}">
                                    {{ $message->isAnswered() ? __('admin.inbox.answered') : __('admin.inbox.waiting') }}
                                </span>
                            </td>
                            <td data-label="{{ __('common.actions') }}" class="actions-cell">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.inbox.show', $message->id) }}">{{ __('admin.inbox.open') }}</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $messages])
        @endif
    </section>
@endsection
