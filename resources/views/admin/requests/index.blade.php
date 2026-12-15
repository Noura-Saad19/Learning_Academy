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

    <div id="requests-listing" data-ajax-list>
    <div class="page-head" data-list-part="heading">
        <div>
            <h1>{{ __('admin.requests.title') }}</h1>
            <p class="page-sub">
                {{ __('admin.requests.subtitle', ['pending' => $counts['pending'], 'total' => $counts['all']]) }}
            </p>
        </div>
    </div>

    <div class="queue-toolbar">
        <nav data-list-part="tabs" class="queue-tabs" aria-label="{{ __('admin.requests.status_filter') }}">
            @foreach ($tabs as $key => $label)
                <a data-list-link data-list-filter="status" @if($status === $key) aria-current="page" @endif class="queue-tab {{ $status === $key ? 'active' : '' }}"
                   href="{{ route('admin.requests.index', array_merge(['status' => $key], $carried)) }}">
                    {{ $label }}
                    <span class="queue-tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form data-list-form class="filter-bar" method="GET" action="{{ route('admin.requests.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            {{-- The order the admin chose travels with the search and the
                 filters, so narrowing the list keeps it. --}}
            @if ($sort !== '')
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
            @endif
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.requests.search_placeholder') }}" aria-label="{{ __('admin.requests.search_label') }}">
            @include('shared.filter-selects', ['filters' => $filters])
            <span class="filter-actions">
                @include('admin.inc.search-button')
                <a data-list-clear data-list-link class="btn btn-outline-secondary filter-control"
                   @if($search === '' && ! \App\Support\ListFilters::any($filters)) hidden @endif
                       href="{{ route('admin.requests.index', ['status' => $status]) }}">{{ __('admin.requests.clear') }}</a>
                <a class="btn btn-outline-secondary filter-control" data-list-export
                   href="{{ route('admin.exports.requests', array_filter(array_merge(request()->query(), ['status' => $status]))) }}">
                    {{ __('admin.exports.button') }}
                </a>
            </span>
        </form>
    </div>

    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <section class="panel" data-list-part="results" tabindex="-1">
        @php
            // The Answer column is where an admin answers a request, so the
            // pending tab always has it. On the decided tabs it only carries
            // something a reader cannot get elsewhere: a trainer's report. When
            // no row on the tab has one, the column would be empty for
            // everybody, so it is not printed at all.
            $showAnswer = $status === 'pending'
                || $requests->contains(fn ($row) => $row->reported_at !== null);
        @endphp
        <div class="panel-head">
            <h2>{{ $tabs[$status] }}</h2>
            <span class="panel-count">{{ trans_choice('common.requests', $requests->total(), ['count' => $requests->total()]) }}</span>
        </div>

        @if ($requests->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.requests.empty_title') }}</strong>
                @if ($search !== '')
                    {{ __('admin.requests.empty_search', ['search' => $search, 'clear' => '']) }}<a data-list-link href="{{ route('admin.requests.index', ['status' => $status]) }}">{{ __('admin.requests.clear_search') }}</a>.
                @elseif (\App\Support\ListFilters::any($filters))
                    {{ __('common.filter.no_match') }}
                    <a data-list-link href="{{ route('admin.requests.index', ['status' => $status]) }}">{{ __('common.filter.clear') }}</a>.
                @elseif ($status === 'pending')
                    {{ __('admin.requests.empty_pending', ['all' => '']) }}<a data-list-link href="{{ route('admin.requests.index', ['status' => 'all']) }}">{{ __('admin.requests.see_all') }}</a>.
                @else
                    {{ __('admin.requests.empty_status') }}
                @endif
            </div>
        @else
            @include('shared.inc.sort-chips', ['columns' => $sortColumns, 'sort' => $sort, 'dir' => $dir])

            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        @include('shared.inc.sort-th', ['key' => 'student', 'label' => $sortColumns['student'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'course', 'label' => $sortColumns['course'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'requested', 'label' => $sortColumns['requested'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'status', 'label' => $sortColumns['status'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'payment', 'label' => $sortColumns['payment'], 'sort' => $sort, 'dir' => $dir])
                        @if ($showAnswer)
                            <th scope="col" class="text-end">{{ __('admin.requests.th_answer') }}</th>
                        @endif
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
                            <td data-label="{{ __('admin.requests.th_student') }}">
                                <div class="cell-person">
                                    <span class="avatar">{{ $initials($enrollment->student_name) }}</span>
                                    <span class="cell-person-text">
                                        <a class="name" title="{{ $enrollment->student_name }}"
                                           href="{{ route('admin.students.showCourses', $enrollment->student_id) }}">{{ $enrollment->student_name }}</a>
                                        <span class="email" title="{{ $enrollment->student_email }}">{{ $enrollment->student_email }}</span>
                                        @if ($enrollment->student_archived_at)
                                            {{-- the student is out of the working lists, but this request is still theirs --}}
                                            <span class="academy-status">{{ __('admin.badges.archived_student') }}</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-label="{{ __('admin.requests.th_course') }}">
                                {{ $enrollment->course_name }}
                                @if ($enrollment->course_archived_at)
                                    {{-- the course is off the site, but the request it took is still here --}}
                                    <span class="academy-status">{{ __('admin.courses.archived_badge') }}</span>
                                @endif
                            </td>
                            <td class="cell-muted" data-label="{{ __('admin.requests.th_requested') }}">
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
                                    {{ \App\Support\EmptyValue::DASH }}
                                @endif
                            </td>
                            <td data-label="{{ __('admin.requests.th_status') }}">
                                <span class="academy-status academy-status--{{ $enrollment->status }}">{{ $statusLabels[$enrollment->status] ?? ucfirst($enrollment->status) }}</span>
                            </td>
                            <td data-label="{{ __('admin.requests.th_payment') }}">
                                @php($money = $payments[$enrollment->id] ?? null)
                                @if ($money)
                                    {{-- the money state sits beside the request state, so an
                                         unpaid place is visible without opening the student --}}
                                    {{-- the state only: the amount is on the student's own
                                         course list, and the queue has five other columns to
                                         fit on a laptop screen --}}
                                    <span class="academy-status academy-status--{{ $money->state() }}" title="{{ $money->formattedAmount() }}">{{ $money->stateLabel() }}</span>
                                @else
                                    <span class="cell-muted">{{ __('admin.requests.no_payment') }}</span>
                                @endif
                            </td>
                            @if ($showAnswer)
                            <td class="text-end actions-cell" data-label="{{ __('admin.requests.th_answer') }}">
                                @if ($enrollment->reported_at)
                                    <div class="text-start mb-2 text-break">
                                        <strong>{{ __('rejection.trainer_report') }}</strong><br>
                                        <small><bdi>{{ $enrollment->reported_by_trainer_name }}</bdi> · {{ \Illuminate\Support\Carbon::parse($enrollment->reported_at)->translatedFormat('d M Y, H:i') }}</small><br>
                                        <bdi>{{ \App\Models\RejectionReason::labelFor($enrollment->report_reason_en, $enrollment->report_reason_ar, $enrollment->report_reason_text) }}</bdi><br>
                                        <bdi>{{ $enrollment->report_note }}</bdi>
                                    </div>
                                @endif
                                @if ($enrollment->status === 'pending')
                                    <div class="action-group">
                                        <form method="POST"
                                              action="{{ route('admin.students.approveCourses', [$enrollment->student_id, $enrollment->course_id]) }}">
                                            @csrf
                                            <button type="submit" class="academy-table-action">{{ __('admin.requests.approve') }}</button>
                                        </form>
                                        {{-- the box asks why before this posts
                                             (js/reject-reason.js); with JavaScript off it
                                             posts with no reason recorded --}}
                                        <form method="POST"
                                              action="{{ route('admin.students.rejectCourses', [$enrollment->student_id, $enrollment->course_id]) }}"
                                              data-reject-summary="{{ $enrollment->student_name }} · {{ $enrollment->course_name }}"
                                              onsubmit="return confirm('{{ __('admin.requests.reject_confirm') }}');">
                                            @csrf
                                            <input type="hidden" name="rejection_reason" value="" data-reject-reason>
                                            <input type="hidden" name="rejection_reason_other" value="" data-reject-reason-other>
                                            <button type="submit" class="academy-table-action academy-table-action--danger" data-reject-open>{{ __('admin.requests.reject') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>


            @include('admin.inc.pager', ['rows' => $requests])
        @endif
    </section>

    </div>

    @include('admin.inc.reject-reason-modal')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
@endpush
