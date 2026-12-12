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
        $maxCourses = max(1, (int) $courses_by_category->max('courses_count'));
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.dashboard.title') }}</h1>
            <p class="page-sub">
                {{ __('admin.dashboard.welcome', ['name' => $admin_name]) }}
                @if ($archived_courses_count > 0 || $archived_students_count > 0)
                    {{ __('admin.dashboard.archived_note', ['courses' => $archived_courses_count, 'students' => $archived_students_count]) }}
                @endif
            </p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('front.homepage') }}" target="_blank" rel="noopener">{{ __('admin.dashboard.view_site') }}</a>
    </div>

    <div class="stat-grid">
        <a class="stat-card" href="{{ route('admin.students.index') }}">
            <div class="stat-top">
                <span class="stat-icon tint-navy">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                </span>
            </div>
            <div>
                <p class="stat-value">{{ $students_count }}</p>
                <p class="stat-label">{{ __('admin.dashboard.students') }}</p>
            </div>
            <span class="stat-link">{{ __('admin.dashboard.all_students') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
        </a>

        <a class="stat-card" href="{{ route('admin.courses.index') }}">
            <div class="stat-top">
                <span class="stat-icon tint-coral">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                </span>
            </div>
            <div>
                <p class="stat-value">{{ $courses_count }}</p>
                <p class="stat-label">{{ __('admin.dashboard.courses') }}</p>
            </div>
            <span class="stat-link">{{ __('admin.dashboard.all_courses') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
        </a>

        <a class="stat-card" href="{{ route('admin.trainers.index') }}">
            <div class="stat-top">
                <span class="stat-icon tint-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
            </div>
            <div>
                <p class="stat-value">{{ $trainers_count }}</p>
                <p class="stat-label">{{ __('admin.dashboard.trainers') }}</p>
            </div>
            <span class="stat-link">{{ __('admin.dashboard.all_trainers') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
        </a>

        <a class="stat-card" href="{{ route('admin.cats.index') }}">
            <div class="stat-top">
                <span class="stat-icon tint-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                </span>
            </div>
            <div>
                <p class="stat-value">{{ $categories_count }}</p>
                <p class="stat-label">{{ __('admin.dashboard.categories') }}</p>
            </div>
            <span class="stat-link">{{ __('admin.dashboard.all_categories') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
        </a>
    </div>

    <section class="attention">
        <div class="attention-copy">
            <span class="attention-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 16 14"/></svg>
            </span>
            <div>
                <h2>{{ __('admin.dashboard.attention_title') }}</h2>
                <p>{{ __('admin.dashboard.attention_body', ['pending' => $pending_requests_count, 'total' => $requests_count]) }}</p>
            </div>
        </div>

        <div class="attention-actions">
            <span class="attention-count">{{ $pending_requests_count }}</span>
            <a class="btn-accent" href="{{ route('admin.requests.index') }}">{{ __('admin.dashboard.review_requests') }}</a>
        </div>
    </section>

    <div class="dash-grid">
        <section class="panel">
            <div class="panel-head">
                <h2>{{ __('admin.dashboard.latest_requests') }}</h2>
                <a class="panel-link" href="{{ route('admin.requests.index') }}">{{ __('admin.dashboard.view_pending') }}</a>
            </div>

            @if ($latest_requests->isEmpty())
                <div class="empty-state">
                    <strong>{{ __('admin.dashboard.requests_empty_title') }}</strong>
                    {{ __('admin.dashboard.requests_empty_body') }}
                </div>
            @else
                <div class="panel-body">
                    <table class="mini-table">
                        <colgroup>
                            <col>
                            <col style="width: 196px">
                            <col style="width: 62px">
                            {{-- wide enough for the longest status label ("Approved", "قيد الانتظار")
                                 plus the pill's own padding, so the label never breaks mid-word --}}
                            <col style="width: 124px">
                        </colgroup>
                        <thead>
                        <tr>
                            <th>{{ __('admin.dashboard.th_student') }}</th>
                            <th>{{ __('admin.dashboard.th_course') }}</th>
                            <th>{{ __('admin.dashboard.th_date') }}</th>
                            <th>{{ __('admin.dashboard.th_status') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($latest_requests as $request)
                            <tr>
                                <td>
                                    <div class="cell-person">
                                        <span class="avatar">{{ $initials($request->student_name) }}</span>
                                        <span class="cell-person-text">
                                            <a class="name" title="{{ $request->student_name }}" href="{{ route('admin.students.showCourses', $request->student_id) }}">{{ $request->student_name }}</a>
                                            <span class="email" title="{{ $request->student_email }}">{{ $request->student_email }}</span>
                                            @if ($request->student_archived_at)
                                                <span class="badge bg-secondary">{{ __('admin.badges.archived_student') }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="cell-course" title="{{ $request->course_name }}">
                                    {{ $request->course_name }}
                                    @if ($request->course_archived_at)
                                        <span class="badge bg-secondary">{{ __('admin.courses.archived_badge') }}</span>
                                    @endif
                                </td>
                                <td class="cell-muted">{{ \Illuminate\Support\Carbon::parse($request->created_at)->translatedFormat('d M') }}</td>
                                <td><span class="academy-status academy-status--{{ $request->status }}">{{ $statusLabels[$request->status] ?? ucfirst($request->status) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="side-stack">
            <section class="panel">
                <div class="panel-head">
                    <h2>{{ __('admin.dashboard.courses_by_category') }}</h2>
                    <a class="panel-link" href="{{ route('admin.cats.index') }}">{{ __('admin.dashboard.manage') }}</a>
                </div>

                <div class="panel-body">
                    @forelse ($courses_by_category as $category)
                        <div class="bar-row">
                            <div class="bar-label">
                                <span>{{ $category->name }}</span>
                                <strong>{{ $category->courses_count }}</strong>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ round($category->courses_count / $maxCourses * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>{{ __('admin.dashboard.categories_empty_title') }}</strong>
                            {{ __('admin.dashboard.categories_empty_body') }}
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>{{ __('admin.dashboard.newest_students') }}</h2>
                    <a class="panel-link" href="{{ route('admin.students.index') }}">{{ __('admin.dashboard.all_students') }}</a>
                </div>

                <div class="panel-body">
                    @forelse ($latest_students as $student)
                        <div class="person-row">
                            <span class="avatar">{{ $initials($student->name) }}</span>
                            <span class="person-meta">
                                <span class="name">
                                    {{ $student->name }}
                                    @if ($student->archived_at)
                                        <span class="badge bg-secondary">{{ __('admin.badges.archived') }}</span>
                                    @endif
                                </span>
                                <span class="email">{{ $student->speciality ?: $student->email }}</span>
                            </span>
                            <span class="person-when">{{ $student->created_at ? $student->created_at->translatedFormat('d M') : '' }}</span>
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>{{ __('admin.dashboard.students_empty_title') }}</strong>
                            {{ __('admin.dashboard.students_empty_body') }}
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

@endsection
