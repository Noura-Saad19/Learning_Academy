@extends('trainer.layout')
@section('title', 'Trainer overview')
@section('content')
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.dashboard.eyebrow') }}</p>
            <h1>{{ __('trainer.dashboard.welcome') }}<bdi>{{ $trainer->name }}</bdi></h1>
            <p>{{ __('trainer.dashboard.intro') }}</p>
        </div>
        @if($requests->total())
            <a class="button button-light" href="#requests">Review requests <span aria-hidden="true">↓</span></a>
        @endif
    </section>
    <ul class="stats" aria-label="Trainer totals">
        <li class="card stat"><span>{{ __('trainer.dashboard.courses') }}</span><strong>{{ $courses->total() }}</strong><small>{{ __('trainer.dashboard.courses_hint') }}</small></li>
        <li class="card stat"><span>{{ __('trainer.dashboard.enrollments') }}</span><strong>{{ $enrolledCount }}</strong><small>{{ __('trainer.dashboard.enrollments_hint') }}</small></li>
        <li class="card stat stat-pending"><span>{{ __('trainer.dashboard.waiting') }}</span><strong>{{ $requests->total() }}</strong><small>{{ __('trainer.dashboard.waiting_hint') }}</small></li>
    </ul>
    <div class="dashboard-grid">
        <section id="requests" aria-labelledby="requests-heading">
            <div class="section-heading"><div><p class="eyebrow">{{ __('trainer.dashboard.attention_eyebrow') }}</p><h2 id="requests-heading">{{ __('trainer.dashboard.requests') }}</h2></div><span class="pill pill-pending">{{ $requests->total() }} pending</span></div>
            <div class="card roster">
                @forelse($requests as $enrollment)
                    <article class="request-row">
                        <div class="row-body">
                            <h3><bdi>{{ $enrollment->student_name }}</bdi></h3>
                            <p><bdi>{{ $enrollment->course_name }}</bdi> <span class="row-dot" aria-hidden="true">·</span> {{ $enrollment->created_at ? \Illuminate\Support\Carbon::parse($enrollment->created_at)->format('M j, Y') : 'Date unavailable' }}</p>
                        </div>
                        <form method="post" action="{{ route('trainer.requests.decide', [$enrollment->course_id, $enrollment->student_id]) }}" class="decision-actions" aria-label="Enrollment for {{ $enrollment->student_name }} in {{ $enrollment->course_name }}">
                            @csrf
                            <button class="button button-outline" type="submit" name="decision" value="reject">{{ __('trainer.action.reject') }}</button>
                            <button class="button button-primary" type="submit" name="decision" value="approve">{{ __('trainer.action.approve') }}</button>
                        </form>
                    </article>
                @empty
                    <div class="empty"><h3>{{ $requests->total() ? 'No requests on this page' : 'You’re caught up' }}</h3><p>{{ __('trainer.dashboard.requests_empty') }}</p></div>
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $requests, 'label' => 'Requests'])
        </section>
        <section id="courses" aria-labelledby="courses-heading">
            <div class="section-heading"><div><p class="eyebrow">{{ __('trainer.dashboard.classroom_eyebrow') }}</p><h2 id="courses-heading">{{ __('trainer.dashboard.my_courses') }}</h2></div></div>
            <div class="card roster">
                @forelse($courses as $course)
                    <article class="course-row">
                        <h3><a href="{{ route('trainer.courses.show', $course) }}"><bdi>{{ $course->name }}</bdi><span aria-hidden="true">↗</span></a></h3>
                        <div class="course-tags"><span class="pill">{{ $course->enrolled_count }} enrolled</span><span class="pill {{ $course->pending_count ? 'pill-pending' : '' }}">{{ $course->pending_count }} pending</span></div>
                    </article>
                @empty
                    <div class="empty"><h3>{{ $courses->total() ? 'No courses on this page' : 'No courses assigned yet' }}</h3><p>{{ __('trainer.dashboard.courses_empty') }}</p></div>
                @endforelse
            </div>
            @include('trainer.partials.pagination', ['paginator' => $courses, 'label' => 'Courses'])
        </section>
    </div>
@endsection
