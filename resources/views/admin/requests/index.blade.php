@extends('admin.layout')

@section('content')

    @php
        $initials = function ($name) {
            $parts = preg_split('/\s+/', trim((string) $name));
            $letters = '';

            foreach (array_slice($parts, 0, 2) as $part) {
                $letters .= mb_substr($part, 0, 1);
            }

            return mb_strtoupper($letters);
        };

        $statusLabels = __('common.status');

        $tabs = [
            'pending' => __('admin.requests.tab_pending'),
            'approve' => __('admin.requests.tab_approve'),
            'reject' => __('admin.requests.tab_reject'),
            'all' => __('admin.requests.tab_all'),
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.requests.title') }}</h1>
            <p class="page-sub">
                {{ __('admin.requests.subtitle', ['pending' => $counts['pending'], 'total' => $counts['all']]) }}
            </p>
        </div>
    </div>

    <div class="queue-toolbar">
        <nav class="queue-tabs" aria-label="{{ __('admin.requests.status_filter') }}">
            @foreach ($tabs as $key => $label)
                <a class="queue-tab {{ $status === $key ? 'active' : '' }}"
                   href="{{ route('admin.requests.index', array_filter(['status' => $key, 'q' => $search !== '' ? $search : null])) }}">
                    {{ $label }}
                    <span class="queue-tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form class="filter-bar" method="GET" action="{{ route('admin.requests.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input class="form-control" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.requests.search_placeholder') }}" aria-label="{{ __('admin.requests.search_label') }}">
            <button class="btn btn-sm btn-primary" type="submit">{{ __('admin.requests.search') }}</button>
            @if ($search !== '')
                <a class="btn btn-sm btn-outline-secondary"
                   href="{{ route('admin.requests.index', ['status' => $status]) }}">{{ __('admin.requests.clear') }}</a>
            @endif
        </form>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ $tabs[$status] }}</h2>
            <span class="panel-count">{{ trans_choice('common.requests', $requests->total(), ['count' => $requests->total()]) }}</span>
        </div>

        @if ($requests->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.requests.empty_title') }}</strong>
                @if ($search !== '')
                    {{ __('admin.requests.empty_search', ['search' => $search, 'clear' => '']) }}<a href="{{ route('admin.requests.index', ['status' => $status]) }}">{{ __('admin.requests.clear_search') }}</a>.
                @elseif ($status === 'pending')
                    {{ __('admin.requests.empty_pending', ['all' => '']) }}<a href="{{ route('admin.requests.index', ['status' => 'all']) }}">{{ __('admin.requests.see_all') }}</a>.
                @else
                    {{ __('admin.requests.empty_status') }}
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.requests.th_student') }}</th>
                        <th scope="col">{{ __('admin.requests.th_course') }}</th>
                        <th scope="col">{{ __('admin.requests.th_requested') }}</th>
                        <th scope="col">{{ __('admin.requests.th_status') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.requests.th_answer') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($requests as $enrollment)
                        @php
                            $requestedAt = $enrollment->created_at
                                ? \Illuminate\Support\Carbon::parse($enrollment->created_at)
                                : null;
                            $waitingDays = $requestedAt ? (int) $requestedAt->diffInDays(now()) : 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="cell-person">
                                    <span class="avatar">{{ $initials($enrollment->student_name) }}</span>
                                    <span class="cell-person-text">
                                        <a class="name" title="{{ $enrollment->student_name }}"
                                           href="{{ route('admin.students.showCourses', $enrollment->student_id) }}">{{ $enrollment->student_name }}</a>
                                        <span class="email" title="{{ $enrollment->student_email }}">{{ $enrollment->student_email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $enrollment->course_name }}</td>
                            <td class="cell-muted">
                                @if ($requestedAt)
                                    {{ $requestedAt->translatedFormat('d M Y') }}
                                    @if ($enrollment->status === 'pending')
                                        <span class="waiting">
                                            {{ $waitingDays < 1
                                                ? __('admin.requests.asked_today')
                                                : __('admin.requests.waiting_days', ['days' => trans_choice('common.days', $waitingDays, ['count' => $waitingDays])]) }}
                                        </span>
                                    @endif
                                @else
                                    {{ __('common.not_recorded') }}
                                @endif
                            </td>
                            <td>
                                <span class="status status-{{ $enrollment->status }}">{{ $statusLabels[$enrollment->status] ?? ucfirst($enrollment->status) }}</span>
                            </td>
                            <td class="text-end actions-cell">
                                @if ($enrollment->status === 'pending')
                                    <div class="action-group">
                                        <form method="POST"
                                              action="{{ route('admin.students.approveCourses', [$enrollment->student_id, $enrollment->course_id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-info">{{ __('admin.requests.approve') }}</button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('admin.students.rejectCourses', [$enrollment->student_id, $enrollment->course_id]) }}"
                                              onsubmit="return confirm('{{ __('admin.requests.reject_confirm') }}');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.requests.reject') }}</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="cell-muted">{{ __('admin.requests.answered') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pager">
                <span class="pager-info">{{ __('admin.requests.pager_showing', ['from' => $requests->firstItem(), 'to' => $requests->lastItem(), 'total' => $requests->total()]) }}</span>

                <span class="pager-links">
                    @if ($requests->onFirstPage())
                        <span class="pager-btn disabled">{{ __('admin.requests.pager_previous') }}</span>
                    @else
                        <a class="pager-btn" href="{{ $requests->previousPageUrl() }}">{{ __('admin.requests.pager_previous') }}</a>
                    @endif

                    <span class="pager-page">{{ __('admin.requests.pager_page', ['page' => $requests->currentPage(), 'last' => $requests->lastPage()]) }}</span>

                    @if ($requests->hasMorePages())
                        <a class="pager-btn" href="{{ $requests->nextPageUrl() }}">{{ __('admin.requests.pager_next') }}</a>
                    @else
                        <span class="pager-btn disabled">{{ __('admin.requests.pager_next') }}</span>
                    @endif
                </span>
            </div>
        @endif
    </section>

@endsection
