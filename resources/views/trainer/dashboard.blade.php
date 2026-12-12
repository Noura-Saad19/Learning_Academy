@extends('trainer.layout')
@section('title', 'Trainer overview')
@section('content')
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.dashboard.eyebrow') }}</p>
            <h1>{{ __('trainer.dashboard.welcome') }}<bdi>{{ $trainer->name }}</bdi></h1>
            <p>{{ __('trainer.dashboard.intro') }}</p>
        </div>
        @if($pendingTotal)
            <a class="button button-light" href="#requests">{{ __('trainer.dashboard.review_requests') }} <span aria-hidden="true">↓</span></a>
        @endif
    </section>
    <ul class="stats" aria-label="Trainer totals">
        <li class="card stat"><span>{{ __('trainer.dashboard.courses') }}</span><strong>{{ $courses->total() }}</strong><small>{{ __('trainer.dashboard.courses_hint') }}</small></li>
        <li class="card stat"><span>{{ __('trainer.dashboard.enrollments') }}</span><strong>{{ $enrolledCount }}</strong><small>{{ __('trainer.dashboard.enrollments_hint') }}</small></li>
        <li class="card stat stat-pending"><span>{{ __('trainer.dashboard.waiting') }}</span><strong>{{ $pendingTotal }}</strong><small>{{ __('trainer.dashboard.waiting_hint') }}</small></li>
    </ul>
    <div class="dashboard-grid">
        <section id="requests" aria-labelledby="requests-heading">
            <div class="section-heading">
                <div><p class="eyebrow">{{ __('trainer.dashboard.attention_eyebrow') }}</p><h2 id="requests-heading">{{ __('trainer.dashboard.requests') }}</h2></div>
                <div class="heading-pills">
                    @if($newSince > 0)
                        <span class="pill pill-new">{{ __('trainer.dashboard.new_since', ['count' => $newSince]) }}</span>
                    @endif
                    <span class="pill pill-pending">{{ $pendingTotal }} {{ __('trainer.dashboard.pending') }}</span>
                </div>
            </div>
            {{-- The filter and the student search stay on screen while the queue
                 scrolls on a phone, so narrowing it never means scrolling back. --}}
            <div class="queue-controls">
                <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}#requests">
                    @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
                    @include('shared.filter-selects', ['filters' => $filters, 'class' => 'list-filter-field'])
                    <input class="list-filter-field" type="search" name="student" value="{{ $studentSearch }}" maxlength="100"
                           placeholder="{{ __('trainer.dashboard.search_students') }}" aria-label="{{ __('trainer.dashboard.search_students') }}">
                    <button class="button button-quiet" type="submit">{{ __('common.search') }}</button>
                    @if(\App\Support\ListFilters::any($filters) || $studentSearch !== '')
                        <a class="button button-quiet" href="{{ route('trainer.dashboard', array_filter(['q' => $search])) }}#requests">{{ __('common.filter.clear') }}</a>
                    @endif
                </form>
            </div>
            {{-- One form for the page: the row checkboxes join it by id, so a row
                 can still carry its own approve and reject buttons. --}}
            {{-- The page's form lives on its own so the bar can stick to the
                 bottom of the screen on a phone while the rows scroll: the bar's
                 controls and the row checkboxes all belong to it by id. --}}
            <form id="bulk" method="post" action="{{ route('trainer.requests.decide-many') }}">
                @csrf
                @if($requests->currentPage() > 1)<input type="hidden" name="request_page" value="{{ $requests->currentPage() }}">@endif
                @if($filters[0]['value'] !== '')<input type="hidden" name="course" value="{{ $filters[0]['value'] }}">@endif
                @if($studentSearch !== '')<input type="hidden" name="student" value="{{ $studentSearch }}">@endif
                @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            </form>
            @if($requests->count())
            <div class="bulk-bar">
                <label class="bulk-select">
                    <input type="checkbox" form="bulk" name="select_all" value="1" data-select-all>
                    {{ __('trainer.bulk.select_all') }}
                </label>
                <div class="bulk-actions">
                    <button class="button button-outline" type="submit" form="bulk" name="decision" value="reject">{{ __('trainer.bulk.reject_selected') }}</button>
                    <button class="button button-primary" type="submit" form="bulk" name="decision" value="approve">{{ __('trainer.bulk.approve_selected') }}</button>
                </div>
            </div>
            @endif
            <div class="card roster">
                @forelse($requests as $enrollment)
                    @php($when = \Illuminate\Support\Carbon::parse($enrollment->created_at))
                    @php($isNew = $lastSeen !== null && $when->greaterThan($lastSeen))
                    <article class="request-row">
                        <input class="row-check" type="checkbox" form="bulk" name="selected[]" value="{{ $enrollment->id }}"
                               aria-label="{{ __('trainer.bulk.select_one', ['name' => $enrollment->student_name]) }}">
                        <div class="row-body">
                            <h3>
                                <a href="{{ route('trainer.requests.show', ['enrollment' => $enrollment->id] + $back) }}"><bdi>{{ $enrollment->student_name }}</bdi></a>
                                @if($isNew)<span class="pill pill-new">{{ __('trainer.row.new') }}</span>@endif
                            </h3>
                            <p class="row-meta">
                                <bdi class="row-course">{{ $enrollment->course_name }}</bdi>
                                <span class="row-dot" aria-hidden="true">·</span>
                                <time datetime="{{ $when->toIso8601String() }}">{{ $when->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}</time>
                                <span class="row-dot row-dot-email" aria-hidden="true">·</span>
                                <bdi class="row-email">{{ $enrollment->student_email }}</bdi>
                            </p>
                        </div>
                        <form method="post" action="{{ route('trainer.requests.decide', [$enrollment->course_id, $enrollment->student_id]) }}" class="decision-actions" aria-label="Enrollment for {{ $enrollment->student_name }} in {{ $enrollment->course_name }}">
                            @csrf
                            {{-- Answering a request returns to this page, not the first one. --}}
                            @if($requests->currentPage() > 1)
                                <input type="hidden" name="request_page" value="{{ $requests->currentPage() }}">
                            @endif
                            @if($filters[0]['value'] !== '')
                                <input type="hidden" name="course" value="{{ $filters[0]['value'] }}">
                            @endif
                            @if($studentSearch !== '')
                                <input type="hidden" name="student" value="{{ $studentSearch }}">
                            @endif
                            @if($search !== '')
                                <input type="hidden" name="q" value="{{ $search }}">
                            @endif
                            <button class="button button-outline" type="submit" name="decision" value="reject">{{ __('trainer.action.reject') }}</button>
                            <button class="button button-primary" type="submit" name="decision" value="approve">{{ __('trainer.action.approve') }}</button>
                        </form>
                    </article>
                @empty
                    @if(\App\Support\ListFilters::any($filters) || $studentSearch !== '')
                        <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.dashboard', array_filter(['q' => $search])) }}#requests">{{ __('common.filter.clear') }}</a></p></div>
                    @else
                        <div class="empty"><h3>{{ $requests->total() ? __('trainer.dashboard.requests_page_empty') : __('trainer.dashboard.requests_caught_up') }}</h3><p>{{ __('trainer.dashboard.requests_empty') }}</p></div>
                    @endif
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $requests, 'label' => __('trainer.dashboard.requests')])
        </section>
        <section id="courses" aria-labelledby="courses-heading">
            <div class="section-heading"><div><p class="eyebrow">{{ __('trainer.dashboard.classroom_eyebrow') }}</p><h2 id="courses-heading">{{ __('trainer.dashboard.my_courses') }}</h2></div></div>
            {{-- Find one course by name in a long list. --}}
            <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}#courses">
                @if($filters[0]['value'] !== '')<input type="hidden" name="course" value="{{ $filters[0]['value'] }}">@endif
                <input class="list-filter-field" type="search" name="q" value="{{ $search }}" maxlength="100"
                       placeholder="{{ __('trainer.dashboard.search_courses') }}" aria-label="{{ __('trainer.dashboard.search_courses') }}">
                <button class="button button-quiet" type="submit">{{ __('common.search') }}</button>
                @if($search !== '')
                    <a class="button button-quiet" href="{{ route('trainer.dashboard', array_filter(['course' => $filters[0]['value']])) }}#courses">{{ __('common.clear') }}</a>
                @endif
            </form>
            <div class="card roster">
                @forelse($courses as $course)
                    <article class="course-row">
                        <h3><a href="{{ route('trainer.courses.show', $course) }}"><bdi>{{ $course->name }}</bdi><span aria-hidden="true">↗</span></a></h3>
                        <div class="course-tags"><span class="pill">{{ $course->enrolled_count }} enrolled</span><span class="pill {{ $course->pending_count ? 'pill-pending' : '' }}">{{ $course->pending_count }} pending</span></div>
                    </article>
                @empty
                    @if($search !== '')
                        <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.dashboard', array_filter(['course' => $filters[0]['value']])) }}#courses">{{ __('common.clear') }}</a></p></div>
                    @else
                        <div class="empty"><h3>{{ $courses->total() ? 'No courses on this page' : 'No courses assigned yet' }}</h3><p>{{ __('trainer.dashboard.courses_empty') }}</p></div>
                    @endif
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $courses, 'label' => __('trainer.dashboard.my_courses')])
        </section>
    </div>
    {{-- Select all on this page is a convenience: without scripting the checked
         box still submits and the server selects the page itself. --}}
    <script>
        document.querySelectorAll('[data-select-all]').forEach(function (all) {
            all.addEventListener('change', function () {
                document.querySelectorAll('input[form="bulk"][name="selected[]"]').forEach(function (box) {
                    box.checked = all.checked;
                });
            });
        });
    </script>
@endsection
