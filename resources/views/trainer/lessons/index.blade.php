@extends('trainer.layout')
@section('title', __('trainer.lessons.meta_title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.courses.show', $course) }}">{{ __('trainer.lessons.back') }}</a>
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.lessons.eyebrow') }}</p>
            <h1><bdi>{{ $course->displayName() }}</bdi></h1>
            <p>{{ __('trainer.lessons.intro') }}</p>
        </div>
        <span class="pill pill-light">{{ trans_choice('trainer.lessons.count', $lessons->count(), ['count' => $lessons->count()]) }}</span>
    </section>
    <div class="section-heading">
        <div><h2 id="lessons-heading">{{ __('trainer.lessons.heading') }}</h2></div>
        <a class="button button-primary" href="{{ route('trainer.lessons.create', $course) }}">{{ __('trainer.lessons.add') }}</a>
    </div>
    {{-- What a student on this course sees, said once, so a trainer does not
         have to work it out from the pills row by row. --}}
    <p class="roster-note">{{ __('trainer.lessons.on_course', ['count' => $onCourseCount]) }}</p>
    <div class="card roster" aria-labelledby="lessons-heading">
        @forelse($lessons as $lesson)
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $lesson->position }}. {{ $lesson->title }}</bdi></h3>
                    <p>
                        <span class="pill pill-light">{{ $lesson->kindLabel() }}</span>
                        <span class="pill {{ $lesson->isDraft() ? 'pill-pending' : 'pill-light' }}">{{ $lesson->visibilityLabel() }}</span>
                        @if($lesson->isDraft())
                            <span class="row-dot" aria-hidden="true">·</span>
                            <span class="muted">{{ __('trainer.lessons.draft_note') }}</span>
                        @elseif($lesson->description)
                            <span class="row-dot" aria-hidden="true">·</span>
                            <bdi>{{ \Illuminate\Support\Str::limit($lesson->description, 90) }}</bdi>
                        @endif
                    </p>
                </div>
                <div class="row-actions">
                    {{-- The order is changed one place at a time, with a POST and
                         no JavaScript: a drag that fails halfway leaves a course
                         in an order nobody chose, and this cannot. --}}
                    @unless($loop->first)
                        <form method="post" action="{{ route('trainer.lessons.move', [$course, $lesson]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="up">
                            <button class="button button-quiet" type="submit" aria-label="{{ __('trainer.lessons.move_up') }}: {{ $lesson->title }}">↑</button>
                        </form>
                    @endunless
                    @unless($loop->last)
                        <form method="post" action="{{ route('trainer.lessons.move', [$course, $lesson]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="down">
                            <button class="button button-quiet" type="submit" aria-label="{{ __('trainer.lessons.move_down') }}: {{ $lesson->title }}">↓</button>
                        </form>
                    @endunless
                    <a class="button button-quiet" href="{{ route('trainer.lessons.edit', [$course, $lesson]) }}">{{ __('common.edit') }}</a>
                    <form method="post" action="{{ route('trainer.lessons.'.($lesson->isDraft() ? 'publish' : 'unpublish'), [$course, $lesson]) }}">
                        @csrf
                        <button class="button button-quiet" type="submit">{{ $lesson->isDraft() ? __('trainer.lessons.publish') : __('trainer.lessons.unpublish') }}</button>
                    </form>
                    <form method="post" action="{{ route('trainer.lessons.delete', [$course, $lesson]) }}"
                          onsubmit="return confirm('{{ __('trainer.lessons.delete_confirm') }}');">
                        @csrf
                        <button class="button button-quiet button-danger" type="submit">{{ __('trainer.lessons.delete') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="empty">
                <h3>{{ __('trainer.lessons.empty_title') }}</h3>
                <p>{{ __('trainer.lessons.empty_body') }}</p>
            </div>
        @endforelse
    </div>
@endsection
