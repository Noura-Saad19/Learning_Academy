@extends('trainer.layout')
@section('title', __('trainer.course.meta_title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">{{ __('trainer.course.back') }}</a>
    <section class="hero">
        <div><p class="eyebrow">{{ __('trainer.course.eyebrow') }}</p><h1><bdi>{{ $course->name }}</bdi></h1><p><bdi>{{ $course->small_desc }}</bdi></p></div>
        <span class="pill pill-light">{{ $students->total() }} {{ __('trainer.course.enrolled') }}</span>
    </section>
    {{-- One heading, and beside it the work this course still has waiting, so
         the page can send the trainer straight to it. --}}
    <div class="section-heading">
        <div><h2 id="students-heading">{{ __('trainer.course.students') }}</h2></div>
        <div class="waiting-note">
            @if($waiting)
                <span class="pill pill-pending">{{ __('trainer.course.waiting', ['count' => $waiting]) }}</span>
                <a class="button button-quiet" href="{{ route('trainer.dashboard', ['course' => $course->id]) }}#requests">{{ __('trainer.course.review_waiting') }} <span aria-hidden="true">↓</span></a>
            @else
                <span class="muted">{{ __('trainer.course.waiting_none') }}</span>
            @endif
        </div>
    </div>
    {{-- Find one student by name in a long roster. --}}
    <form class="list-filter list-filter--roster" method="get" action="{{ route('trainer.courses.show', $course) }}">
        <input class="list-filter-field filter-control" type="search" name="q" value="{{ $search }}" maxlength="100"
               placeholder="{{ __('trainer.course.search_students') }}" aria-label="{{ __('trainer.course.search_students') }}">
        {{-- Search and Clear travel together, the way every filter bar in the
             app does it, so a phone never leaves one of them on a line alone. --}}
        <div class="filter-actions">
            <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
            @if($search !== '')
                <a class="button button-quiet filter-control" href="{{ route('trainer.courses.show', $course) }}">{{ __('common.clear') }}</a>
            @endif
        </div>
    </form>
    <div class="card roster" aria-labelledby="students-heading">
        @forelse($students as $student)
            @php($approved = \Illuminate\Support\Carbon::parse($student->updated_at))
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $student->name }}</bdi></h3>
                    <p>
                        <bdi>{{ $student->email }}</bdi>
                        <span class="row-dot" aria-hidden="true">·</span>
                        <time datetime="{{ $approved->toIso8601String() }}">{{ __('trainer.course.approved_on', ['date' => $approved->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</time>
                    </p>
                </div>
            </article>
        @empty
            @if($search !== '')
                <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.courses.show', $course) }}">{{ __('common.clear') }}</a></p></div>
            @else
                <div class="empty"><h3>{{ $students->total() ? __('trainer.course.students_page_empty') : __('trainer.course.students_none') }}</h3><p>{{ __('trainer.course.empty') }}</p></div>
            @endif
        @endforelse
    </div>
    @include('trainer.partials.pagination', ['paginator' => $students, 'label' => __('trainer.course.students')])
@endsection
