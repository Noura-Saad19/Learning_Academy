@extends('trainer.layout')
@section('title', __('trainer.progress.lesson_meta_title'))
@section('content')
    @php($days = trans_choice('trainer.progress.days', $stalled_after, ['count' => $stalled_after]))
    <a class="back-link" href="{{ route('trainer.courses.progress', $course) }}">{{ __('trainer.progress.lesson_back') }}</a>
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.progress.lesson_eyebrow') }}</p>
            <h1><bdi>{{ $lesson->title }}</bdi></h1>
            <p>{{ __('trainer.progress.lesson_intro') }}</p>
        </div>
        <span class="pill pill-light">{{ $lesson->kindLabel() }}</span>
    </section>

    <div class="section-heading">
        <div><h2 id="lesson-students-heading">{{ __('trainer.progress.column_student') }}</h2></div>
        <div class="roster-tools">
            <span class="pill">{{ __('trainer.progress.lesson_opened_pill', ['count' => $opened]) }}</span>
            <span class="pill">{{ __('trainer.progress.lesson_completed_pill', ['count' => $completed]) }}</span>
        </div>
    </div>

    <div class="card roster" aria-labelledby="lesson-students-heading">
        @forelse($rows as $row)
            @php($student = $row['student'])
            @php($progress = $row['progress'])
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $student->name }}</bdi></h3>
                    <p>
                        @if($progress && $progress->first_opened_at)
                            <time datetime="{{ $progress->first_opened_at->toIso8601String() }}">{{ __('trainer.progress.opened_on', ['date' => $progress->first_opened_at->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</time>
                        @else
                            {{ __('trainer.progress.not_opened') }}
                        @endif
                        <span class="row-dot" aria-hidden="true">·</span>
                        @if($progress && $progress->isComplete())
                            <time datetime="{{ $progress->completed_at->toIso8601String() }}">{{ __('trainer.progress.completed_on', ['date' => $progress->completed_at->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</time>
                        @else
                            {{ __('trainer.progress.not_completed') }}
                        @endif
                        @if($lesson->kind === \App\Models\Lesson::KIND_VIDEO)
                            <span class="row-dot" aria-hidden="true">·</span>
                            @if($progress && $progress->watchedShare() !== null)
                                @if($progress->reachedTheEnd())
                                    {{ __('trainer.progress.watched_end') }}
                                @else
                                    <bdi>{{ __('trainer.progress.watched_to', [
                                        'position' => \App\Support\CourseProgress::clock($progress->furthest_seconds),
                                        'duration' => \App\Support\CourseProgress::clock($progress->duration_seconds),
                                    ]) }}</bdi>
                                @endif
                            @else
                                {{ __('trainer.progress.watched_none') }}
                            @endif
                        @endif
                    </p>
                </div>
                <div class="row-actions">
                    @if($progress && $progress->isComplete())
                        <span class="pill">{{ __('trainer.progress.state_done_pill') }}</span>
                    @elseif($row['stalled'])
                        <span class="pill pill-pending">{{ __('trainer.progress.stalled_note', ['days' => $days]) }}</span>
                    @elseif($progress)
                        <span class="pill pill-light">{{ __('trainer.progress.state_started_pill') }}</span>
                    @else
                        <span class="pill pill-light">{{ __('trainer.progress.state_not_started_pill') }}</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty">
                <h3>{{ __('trainer.progress.lesson_students_none') }}</h3>
                <p>{{ __('trainer.progress.lesson_students_none_body') }}</p>
            </div>
        @endforelse
    </div>
@endsection
