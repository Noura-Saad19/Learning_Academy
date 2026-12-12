@extends('trainer.layout')
@section('title', 'Course roster')
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">{{ __('trainer.course.back') }}</a>
    <section class="hero">
        <div><p class="eyebrow">{{ __('trainer.course.eyebrow') }}</p><h1><bdi>{{ $course->name }}</bdi></h1><p><bdi>{{ $course->small_desc }}</bdi></p></div>
        <span class="pill pill-light">{{ $students->total() }} enrolled</span>
    </section>
    <div class="section-heading"><div><p class="eyebrow">APPROVED ENROLLMENTS</p><h2>{{ __('trainer.course.students') }}</h2></div></div>
    {{-- Find one student by name in a long roster. --}}
    <form class="list-filter" method="get" action="{{ route('trainer.courses.show', $course) }}">
        <input class="list-filter-field filter-control" type="search" name="q" value="{{ $search }}" maxlength="100"
               placeholder="{{ __('trainer.course.search_students') }}" aria-label="{{ __('trainer.course.search_students') }}">
        <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
        @if($search !== '')
            <a class="button button-quiet filter-control" href="{{ route('trainer.courses.show', $course) }}">{{ __('common.clear') }}</a>
        @endif
    </form>
    <div class="card roster" aria-label="{{ __('trainer.course.students') }}">
        @forelse($students as $student)
            <article class="request-row"><h3><bdi>{{ $student->name }}</bdi></h3></article>
        @empty
            @if($search !== '')
                <div class="empty"><h3>{{ __('common.filter.no_match') }}</h3><p><a href="{{ route('trainer.courses.show', $course) }}">{{ __('common.clear') }}</a></p></div>
            @else
                <div class="empty"><h3>{{ $students->total() ? 'No students on this page' : 'No enrolled students yet' }}</h3><p>{{ __('trainer.course.empty') }}</p></div>
            @endif
        @endforelse
    </div>
    @include('trainer.partials.pagination', ['paginator' => $students, 'label' => __('trainer.course.students')])
@endsection
