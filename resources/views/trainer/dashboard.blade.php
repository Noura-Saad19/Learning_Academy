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
        <section id="requests" aria-labelledby="requests-heading">
            <div class="section-heading"><div><p class="eyebrow">{{ __('trainer.dashboard.attention_eyebrow') }}</p><h2 id="requests-heading">{{ __('trainer.dashboard.requests') }}</h2></div><span class="pill pill-pending">{{ __('trainer.dashboard.pending_pill', ['count' => $pendingTotal]) }}</span></div>
            {{-- Narrow the queue to one of the trainer's courses. --}}
            <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}#requests">
                @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
                @include('shared.filter-selects', ['filters' => $filters, 'class' => 'list-filter-field'])
                <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
                @if(\App\Support\ListFilters::any($filters))
                    <a class="button button-quiet filter-control" href="{{ route('trainer.dashboard', array_filter(['q' => $search])) }}#requests">{{ __('common.filter.clear') }}</a>
                @endif
            </form>
            <div class="card roster">
                @forelse($requests as $enrollment)
                    <article class="request-row">
                        <div class="row-body">
                            <h3><bdi>{{ $enrollment->student_name }}</bdi></h3>
                            <p><bdi>{{ $enrollment->course_name }}</bdi> <span class="row-dot" aria-hidden="true">·</span> <bdi>{{ $enrollment->created_at ? \Illuminate\Support\Carbon::parse($enrollment->created_at)->translatedFormat('d M Y') : __('trainer.dashboard.date_unavailable') }}</bdi></p>
                        </div>
                        <form method="post" action="{{ route('trainer.requests.decide', [$enrollment->course_id, $enrollment->student_id]) }}" class="decision-actions" aria-label="{{ __('trainer.dashboard.decision_label', ['student' => $enrollment->student_name, 'course' => $enrollment->course_name]) }}">
                            @csrf
                            {{-- Answering a request returns to this page, not the first one. --}}
                            @if($requests->currentPage() > 1)
                                <input type="hidden" name="request_page" value="{{ $requests->currentPage() }}">
                            @endif
                            @if($filters[0]['value'] !== '')
                                <input type="hidden" name="course" value="{{ $filters[0]['value'] }}">
                            @endif
                            @if($search !== '')
                                <input type="hidden" name="q" value="{{ $search }}">
                            @endif
                            {{-- The reason travels with a rejection; an approval ignores
                                 it, so the picker stays folded on every row. --}}
                            <details class="reason-picker">
                                <summary>{{ __('rejection.trainer_toggle') }}</summary>
                                <div class="reason-picker-body">
                                    <label for="reason-{{ $enrollment->course_id }}-{{ $enrollment->student_id }}">{{ __('rejection.label') }}</label>
                                    <select id="reason-{{ $enrollment->course_id }}-{{ $enrollment->student_id }}" name="rejection_reason">
                                        <option value="">{{ __('rejection.choose') }}</option>
                                        @foreach(\App\Support\RejectionReason::options() as $reasonKey => $reasonLabel)
                                            <option value="{{ $reasonKey }}">{{ $reasonLabel }}</option>
                                        @endforeach
                                        <option value="{{ \App\Support\RejectionReason::OTHER }}">{{ __('rejection.other') }}</option>
                                    </select>
                                    <label for="reason-note-{{ $enrollment->course_id }}-{{ $enrollment->student_id }}">{{ __('rejection.other_label') }}</label>
                                    <input type="text" id="reason-note-{{ $enrollment->course_id }}-{{ $enrollment->student_id }}"
                                           name="rejection_reason_other" maxlength="{{ \App\Support\RejectionReason::MAX_LENGTH }}"
                                           placeholder="{{ __('rejection.other_placeholder') }}">
                                    {{-- A rejection has to say why; the reject button
                                         below refuses to post until this is answered. --}}
                                    <p class="reason-error" data-reason-error hidden>{{ __('rejection.required') }}</p>
                                </div>
                            </details>
                            <button class="button button-outline" type="submit" name="decision" value="reject">{{ __('trainer.action.reject') }}</button>
                            <button class="button button-primary" type="submit" name="decision" value="approve">{{ __('trainer.action.approve') }}</button>
                        </form>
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
        </section>
        <section id="courses" aria-labelledby="courses-heading">
            <div class="section-heading"><div><p class="eyebrow">{{ __('trainer.dashboard.classroom_eyebrow') }}</p><h2 id="courses-heading">{{ __('trainer.dashboard.my_courses') }}</h2></div></div>
            {{-- Find one course by name in a long list. --}}
            <form class="list-filter" method="get" action="{{ route('trainer.dashboard') }}#courses">
                @if($filters[0]['value'] !== '')<input type="hidden" name="course" value="{{ $filters[0]['value'] }}">@endif
                <input class="list-filter-field filter-control" type="search" name="q" value="{{ $search }}" maxlength="100"
                       placeholder="{{ __('trainer.dashboard.search_courses') }}" aria-label="{{ __('trainer.dashboard.search_courses') }}">
                <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
                @if($search !== '')
                    <a class="button button-quiet filter-control" href="{{ route('trainer.dashboard', array_filter(['course' => $filters[0]['value']])) }}#courses">{{ __('common.clear') }}</a>
                @endif
            </form>
            <div class="card roster">
                @forelse($courses as $course)
                    <article class="course-row">
                        <h3><a href="{{ route('trainer.courses.show', $course) }}"><bdi>{{ $course->name }}</bdi><span aria-hidden="true">↗</span></a></h3>
                        <div class="course-tags"><span class="pill">{{ __('trainer.dashboard.enrolled_pill', ['count' => $course->enrolled_count]) }}</span><span class="pill {{ $course->pending_count ? 'pill-pending' : '' }}">{{ __('trainer.dashboard.pending_pill', ['count' => $course->pending_count]) }}</span>
                            @if($course->capacity !== null)
                                @php($placesLeft = max(0, $course->capacity - $course->enrolled_count))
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
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/trainer-reason.js') }}" defer></script>
@endpush
