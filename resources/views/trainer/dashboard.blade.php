@extends('trainer.layout')
@section('title', __('trainer.dashboard.meta_title'))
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
    <ul class="stats" aria-label="{{ __('trainer.dashboard.totals_label') }}">
        <li class="card stat"><span>{{ __('trainer.dashboard.courses') }}</span><strong>{{ $courses->total() }}</strong><small>{{ __('trainer.dashboard.courses_hint') }}</small></li>
        <li class="card stat"><span>{{ __('trainer.dashboard.enrollments') }}</span><strong>{{ $enrolledCount }}</strong><small>{{ __('trainer.dashboard.enrollments_hint') }}</small></li>
        <li class="card stat stat-pending"><span>{{ __('trainer.dashboard.waiting') }}</span><strong>{{ $pendingTotal }}</strong><small>{{ __('trainer.dashboard.waiting_hint') }}</small></li>
    </ul>
    <div class="dashboard-grid">
        <section id="requests" aria-labelledby="requests-heading" data-ajax-list>
            <div class="section-heading" data-list-part="heading"><div><p class="eyebrow">{{ __('trainer.dashboard.attention_eyebrow') }}</p><h2 id="requests-heading">{{ __('trainer.dashboard.requests') }}</h2></div><span class="pill pill-pending">{{ __('trainer.dashboard.pending_pill', ['count' => $pendingTotal]) }}</span></div>
            {{-- Narrow the queue to one of the trainer's courses. --}}
            <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}" data-list-form>
                {{-- the other list's search rides along, so filtering this one
                     does not throw the other's term out of the address --}}
                <input type="hidden" name="q" value="{{ $search }}">
                @include('shared.filter-selects', ['filters' => $filters, 'class' => 'list-filter-field'])
                <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
                @if(\App\Support\ListFilters::any($filters))
                    <a class="button button-quiet filter-control" href="{{ route('trainer.dashboard', array_filter(['q' => $search])) }}#requests">{{ __('common.filter.clear') }}</a>
                @endif
            </form>
            <p class="list-notice" data-list-notice role="status" aria-live="polite"></p>
            <div data-list-part="results">
            <div class="card roster">
                @forelse($requests as $enrollment)
                    <article class="request-row">
                        <div class="row-body">
                            <h3><bdi>{{ $enrollment->student_name }}</bdi></h3>
                            <p><bdi>{{ $enrollment->course_name }}</bdi> <span class="row-dot" aria-hidden="true">·</span> <bdi>{{ $enrollment->created_at ? \Illuminate\Support\Carbon::parse($enrollment->created_at)->translatedFormat('d M Y') : __('trainer.dashboard.date_unavailable') }}</bdi></p>
                        </div>
                        @if($enrollment->reported_at)
                            <span class="pill pill-pending">{{ __('rejection.report_received') }}</span>
                        @else
                            @php($retryReport = $errors->any() && (string) old('report_target') === (string) $enrollment->id)
                            <details class="reason-picker trainer-report" @if($retryReport) open @endif>
                                <summary>{{ __('rejection.report_title') }}</summary>
                                <form method="post" action="{{ route('trainer.requests.report', [$enrollment->course_id, $enrollment->student_id]) }}" class="decision-actions" aria-label="{{ __('rejection.report_title') }}: {{ $enrollment->student_name }}">
                                    @csrf
                                    <input type="hidden" name="report_target" value="{{ $enrollment->id }}">
                                    {{-- Reporting a request returns to this page, not the first one. --}}
                                    @if($requests->currentPage() > 1)
                                        <input type="hidden" name="request_page" value="{{ $requests->currentPage() }}">
                                    @endif
                                    @if($filters[0]['value'] !== '')
                                        <input type="hidden" name="course" value="{{ $filters[0]['value'] }}">
                                    @endif
                                    @if($search !== '')
                                        <input type="hidden" name="q" value="{{ $search }}">
                                    @endif
                                    <div class="reason-picker-body">
                                        <p>{{ __('rejection.report_private') }}</p>
                                        <label for="reason-{{ $enrollment->id }}">{{ __('rejection.label') }} *</label>
                                        <select id="reason-{{ $enrollment->id }}" name="rejection_reason" required>
                                            <option value="">{{ __('rejection.choose') }}</option>
                                            @foreach($reportReasons as $id => $label)
                                                <option value="{{ $id }}" @if($retryReport && (string) old('rejection_reason') === (string) $id) selected @endif>{{ $label }}</option>
                                            @endforeach
                                            <option value="other" @if($retryReport && old('rejection_reason') === 'other') selected @endif>{{ __('rejection.other') }}</option>
                                        </select>
                                        <label for="reason-other-{{ $enrollment->id }}">{{ __('rejection.report_other') }}</label>
                                        <input name="rejection_reason_other" id="reason-other-{{ $enrollment->id }}" maxlength="255" value="{{ $retryReport && is_string(old('rejection_reason_other')) ? old('rejection_reason_other') : '' }}">
                                        <label for="report-note-{{ $enrollment->id }}">{{ __('rejection.report_note') }} *</label>
                                        <textarea id="report-note-{{ $enrollment->id }}" name="report_note" rows="3" maxlength="500" required>{{ $retryReport && is_string(old('report_note')) ? old('report_note') : '' }}</textarea>
                                        <button class="button button-primary" type="submit">{{ __('rejection.send_report') }}</button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    @if(\App\Support\ListFilters::any($filters))
                        <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.dashboard', array_filter(['q' => $search])) }}#requests">{{ __('common.filter.clear') }}</a></p></div>
                    @else
                        <div class="empty"><h3>{{ $requests->total() ? __('trainer.dashboard.requests_page_empty') : __('trainer.dashboard.requests_caught_up') }}</h3><p>{{ __('trainer.dashboard.requests_empty') }}</p></div>
                    @endif
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $requests, 'label' => __('trainer.dashboard.requests')])
            </div>
        </section>
        <section id="courses" aria-labelledby="courses-heading" data-ajax-list>
            <div class="section-heading" data-list-part="heading"><div><p class="eyebrow">{{ __('trainer.dashboard.classroom_eyebrow') }}</p><h2 id="courses-heading">{{ __('trainer.dashboard.my_courses') }}</h2></div><a class="button button-primary" href="{{ route('trainer.courses.create') }}">{{ __('trainer.courses.create_title') }}</a></div>
            {{-- Find one course by name in a long list. --}}
            <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}" data-list-form>
                {{-- the requests filter rides along, for the same reason --}}
                <input type="hidden" name="course" value="{{ $filters[0]['value'] }}">
                <input class="list-filter-field filter-control" type="search" name="q" value="{{ $search }}" maxlength="100"
                       placeholder="{{ __('trainer.dashboard.search_courses') }}" aria-label="{{ __('trainer.dashboard.search_courses') }}">
                <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
                @if($search !== '')
                    <a class="button button-quiet filter-control" href="{{ route('trainer.dashboard', array_filter(['course' => $filters[0]['value']])) }}#courses">{{ __('common.clear') }}</a>
                @endif
            </form>
            <p class="list-notice" data-list-notice role="status" aria-live="polite"></p>
            <div data-list-part="results">
            <div class="card roster">
                @forelse($courses as $course)
                    <article class="course-row">
                        <h3><a href="{{ route('trainer.courses.show', $course) }}"><bdi>{{ $course->displayName() }}</bdi><span aria-hidden="true">↗</span></a></h3>
                        <div class="course-tags"><span class="pill">{{ __('trainer.dashboard.enrolled_pill', ['count' => $course->enrolled_count]) }}</span><span class="pill {{ $course->pending_count ? 'pill-pending' : '' }}">{{ __('trainer.dashboard.pending_pill', ['count' => $course->pending_count]) }}</span>
                            @if($course->capacity !== null)
                                @php($counts = $places[$course->id] ?? ['approved' => 0, 'held' => 0, 'offered' => 0])
                                @php($placesLeft = max(0, $course->capacity - $counts['approved'] - $counts['held'] - $counts['offered']))
                                <span class="pill {{ $placesLeft === 0 ? 'pill-pending' : '' }}">{{ $placesLeft === 0 ? __('common.course_full') : trans_choice('common.places_left', $placesLeft, ['count' => $placesLeft]) }}</span>
                            @endif
                        </div>
                    </article>
                @empty
                    @if($search !== '')
                        <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.dashboard', array_filter(['course' => $filters[0]['value']])) }}#courses">{{ __('common.clear') }}</a></p></div>
                    @else
                        <div class="empty"><h3>{{ $courses->total() ? __('trainer.dashboard.courses_page_empty') : __('trainer.dashboard.courses_none') }}</h3><p>{{ __('trainer.dashboard.courses_empty') }}</p></div>
                    @endif
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $courses, 'label' => __('trainer.dashboard.my_courses')])
            </div>
        </section>
    </div>

    {{-- The list script speaks the page's language: it reads these off the body,
         the way the dashboard's own header hands them over. --}}
    <script>
        document.body.dataset.listLoading = @json(__('common.list.loading'));
        document.body.dataset.listUpdated = @json(__('common.list.updated'));
        document.body.dataset.listFailed = @json(__('common.list.failed'));
    </script>
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
@endsection
