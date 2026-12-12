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

        $statusLabels = ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'];

        $tabs = [
            'pending' => 'Waiting for an answer',
            'approve' => 'Approved',
            'reject' => 'Rejected',
            'all' => 'All requests',
        ];
    @endphp

    <div id="requests-listing" data-ajax-list>
    <div class="page-head" data-list-part="heading">
        <div>
            <h1>Enrolment requests</h1>
            <p class="page-sub">
                {{ $counts['pending'] }} {{ \Illuminate\Support\Str::plural('request', $counts['pending']) }} waiting for an
                answer out of {{ $counts['all'] }} received. Approving one marks the student as enrolled and emails them;
                rejecting also emails them.
            </p>
        </div>
    </div>

    <div class="queue-toolbar">
        <nav data-list-part="tabs" class="queue-tabs" aria-label="Request status">
            @foreach ($tabs as $key => $label)
                <a data-list-link data-list-filter="status" @if($status === $key) aria-current="page" @endif class="queue-tab {{ $status === $key ? 'active' : '' }}"
                   href="{{ route('admin.requests.index', array_filter(['status' => $key, 'q' => $search !== '' ? $search : null], fn ($value) => $value !== null)) }}">
                    {{ $label }}
                    <span class="queue-tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form data-list-form class="filter-bar" method="GET" action="{{ route('admin.requests.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input class="form-control" type="search" name="q" value="{{ $search }}"
                   placeholder="Search by student name, email or course" aria-label="Search requests">
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
            <a data-list-clear data-list-link class="btn btn-sm btn-outline-secondary" @if($search === '') hidden @endif
                   href="{{ route('admin.requests.index', ['status' => $status]) }}">Clear</a>
        </form>
    </div>

    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <section class="panel" data-list-part="results" tabindex="-1">
        <div class="panel-head">
            <h2>{{ $tabs[$status] }}</h2>
            <span class="panel-count">{{ $requests->total() }}
                {{ \Illuminate\Support\Str::plural('request', $requests->total()) }}</span>
        </div>

        @if ($requests->isEmpty())
            <div class="empty-state">
                <strong>No requests</strong>
                @if ($search !== '')
                    Nothing matches "{{ $search }}".
                    <a data-list-link href="{{ route('admin.requests.index', ['status' => $status]) }}">Clear the search</a>.
                @elseif ($status === 'pending')
                    Every request has an answer.
                    <a data-list-link href="{{ route('admin.requests.index', ['status' => 'all']) }}">See all requests</a>.
                @else
                    Nothing with this status yet.
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">Student</th>
                        <th scope="col">Course</th>
                        <th scope="col">Requested</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Answer</th>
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
                            <td data-label="Student">
                                <div class="cell-person">
                                    <span class="avatar">{{ $initials($enrollment->student_name) }}</span>
                                    <span class="cell-person-text">
                                        <a class="name" title="{{ $enrollment->student_name }}"
                                           href="{{ route('admin.students.showCourses', $enrollment->student_id) }}">{{ $enrollment->student_name }}</a>
                                        <span class="email" title="{{ $enrollment->student_email }}">{{ $enrollment->student_email }}</span>
                                        @if ($enrollment->student_archived_at)
                                            {{-- the student is out of the working lists, but this request is still theirs --}}
                                            <span class="badge bg-secondary">Archived student</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-label="Course">
                                {{ $enrollment->course_name }}
                                @if ($enrollment->course_archived_at)
                                    {{-- the course is off the site, but the request it took is still here --}}
                                    <span class="badge bg-secondary">Archived course</span>
                                @endif
                            </td>
                            <td class="cell-muted" data-label="Requested">
                                @if ($requestedAt)
                                    {{ $requestedAt->format('d M Y') }}
                                    @if ($enrollment->status === 'pending')
                                        <span class="waiting">
                                            {{ $waitingDays < 1
                                                ? 'asked today'
                                                : 'waiting '.$waitingDays.' '.\Illuminate\Support\Str::plural('day', $waitingDays) }}
                                        </span>
                                    @endif
                                @else
                                    Not recorded
                                @endif
                            </td>
                            <td data-label="Status">
                                <span class="status status-{{ $enrollment->status }}">{{ $statusLabels[$enrollment->status] ?? ucfirst($enrollment->status) }}</span>
                            </td>
                            <td class="text-end actions-cell" data-label="Answer">
                                @if ($enrollment->status === 'pending')
                                    <div class="action-group">
                                        <form method="POST"
                                              action="{{ route('admin.students.approveCourses', [$enrollment->student_id, $enrollment->course_id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-info">Approve</button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('admin.students.rejectCourses', [$enrollment->student_id, $enrollment->course_id]) }}"
                                              onsubmit="return confirm('Reject this request? The student is emailed the decision.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="cell-muted">Answered</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pager">
                <span class="pager-info">Showing {{ $requests->firstItem() }} to {{ $requests->lastItem() }}
                    of {{ $requests->total() }}</span>

                <span class="pager-links">
                    @if ($requests->onFirstPage())
                        <span class="pager-btn disabled">Previous</span>
                    @else
                        <a data-list-link class="pager-btn" href="{{ $requests->previousPageUrl() }}">Previous</a>
                    @endif

                    <span class="pager-page">Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}</span>

                    @if ($requests->hasMorePages())
                        <a data-list-link class="pager-btn" href="{{ $requests->nextPageUrl() }}">Next</a>
                    @else
                        <span class="pager-btn disabled">Next</span>
                    @endif
                </span>
            </div>
        @endif
    </section>

    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush
