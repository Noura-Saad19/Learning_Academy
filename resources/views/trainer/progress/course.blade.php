@extends('trainer.layout')
@section('title', __('trainer.progress.meta_title'))
@section('content')
    @php($days = trans_choice('trainer.progress.days', $summary['stalled_after'], ['count' => $summary['stalled_after']]))
    <a class="back-link" href="{{ route('trainer.courses.show', $course) }}">{{ __('trainer.progress.back') }}</a>
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.progress.eyebrow') }}</p>
            <h1><bdi>{{ $course->displayName() }}</bdi></h1>
            <p>{{ __('trainer.progress.intro', ['days' => $days]) }}</p>
        </div>
        <span class="pill pill-light">{{ trans_choice('trainer.progress.students', $summary['students'], ['count' => $summary['students']]) }}</span>
    </section>

    {{-- Three numbers a trainer opens this page for: how much there is to do,
         how many finished it, and how many have stopped. --}}
    <ul class="stats">
        <li class="card stat">
            <span>{{ __('trainer.progress.stat_lessons') }}</span>
            <strong>{{ $summary['lessons'] }}</strong>
            <small>{{ __('trainer.progress.stat_lessons_hint') }}</small>
        </li>
        <li class="card stat">
            <span>{{ __('trainer.progress.stat_finished') }}</span>
            <strong>{{ $summary['finished'] }}</strong>
            <small>{{ __('trainer.progress.stat_finished_hint') }}</small>
        </li>
        <li class="card stat stat-pending">
            <span>{{ __('trainer.progress.stat_stalled') }}</span>
            <strong>{{ $summary['stalled'] }}</strong>
            <small>{{ __('trainer.progress.stat_stalled_hint', ['days' => $days]) }}</small>
        </li>
    </ul>

    <div class="section-heading">
        <div><h2 id="students-heading">{{ __('trainer.progress.students_heading') }}</h2></div>
        <a class="button button-quiet" href="{{ route('trainer.lessons.index', $course) }}">{{ __('trainer.lessons.heading') }}</a>
    </div>
    <p class="roster-note">{{ __('trainer.progress.students_intro') }}</p>

    {{-- Find one student in a long class, or narrow the list to the ones who
         need a word: both travel in the address, so a page of the list keeps
         the filter the trainer was working through. --}}
    <form class="list-filter list-filter--roster list-filter--progress" method="get" action="{{ route('trainer.courses.progress', $course) }}">
        <input class="list-filter-field filter-control" type="search" name="q" value="{{ $search }}" maxlength="100"
               placeholder="{{ __('trainer.progress.search_students') }}" aria-label="{{ __('trainer.progress.search_students') }}">
        @include('shared.filter-selects', ['filters' => $filters, 'class' => 'list-filter-field'])
        <div class="filter-actions">
            <button class="button button-quiet filter-control" type="submit">{{ __('common.search') }}</button>
            @if($search !== '' || $state !== '')
                <a class="button button-quiet filter-control" href="{{ route('trainer.courses.progress', $course) }}">{{ __('common.clear') }}</a>
            @endif
        </div>
    </form>

    <div class="card roster" aria-labelledby="students-heading">
        @forelse($students as $row)
            @php($student = $row['student'])
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $student->name }}</bdi></h3>
                    <p>
                        <bdi>{{ __('trainer.progress.opened_of', ['opened' => $row['opened'], 'total' => $row['total']]) }}</bdi>
                        <span class="row-dot" aria-hidden="true">·</span>
                        <bdi>{{ __('trainer.progress.completed_of', ['completed' => $row['completed']]) }}</bdi>
                        @if($row['last_seen'])
                            <span class="row-dot" aria-hidden="true">·</span>
                            <time datetime="{{ $row['last_seen']->toIso8601String() }}">{{ __('trainer.progress.last_seen', ['date' => $row['last_seen']->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</time>
                        @else
                            <span class="row-dot" aria-hidden="true">·</span>
                            {{ __('trainer.progress.never_opened') }}
                        @endif
                    </p>
                    <div class="progress-bar {{ $row['complete'] ? 'progress-bar--done' : '' }}"
                         role="img" aria-label="{{ __('trainer.progress.bar_aria', ['percent' => $row['percent']]) }}">
                        <span style="width: {{ $row['percent'] }}%"></span>
                    </div>
                </div>
                <div class="row-actions">
                    @if($row['complete'])
                        <span class="pill">{{ __('trainer.progress.state_done_pill') }}</span>
                    @elseif($row['stalled'])
                        <span class="pill pill-pending">{{ __('trainer.progress.state_stalled_pill') }}</span>
                    @elseif($row['opened'] === 0)
                        <span class="pill pill-light">{{ __('trainer.progress.state_not_started_pill') }}</span>
                    @else
                        <span class="pill pill-light">{{ __('trainer.progress.state_started_pill') }}</span>
                    @endif
                </div>
            </article>
        @empty
            @if($search !== '' || $state !== '')
                <div class="empty">
                    <h3>{{ __('trainer.progress.no_match') }}</h3>
                    <p>{{ __('trainer.progress.no_match_body') }}</p>
                </div>
            @else
                <div class="empty">
                    <h3>{{ __('trainer.progress.students_none') }}</h3>
                    <p>{{ __('trainer.progress.students_none_body') }}</p>
                </div>
            @endif
        @endforelse
    </div>
    @include('trainer.partials.pagination', ['paginator' => $students, 'label' => __('trainer.progress.students_heading')])

    <div class="section-heading">
        <div><h2 id="lessons-progress-heading">{{ __('trainer.progress.lessons_heading') }}</h2></div>
    </div>
    <p class="roster-note">{{ __('trainer.progress.lessons_intro') }}</p>
    <div class="card roster" aria-labelledby="lessons-progress-heading">
        @forelse($lessons as $row)
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $row['lesson']->position }}. {{ $row['lesson']->title }}</bdi></h3>
                    <p>
                        <bdi>{{ __('trainer.progress.lesson_opened', ['opened' => $row['opened'], 'total' => $row['total']]) }}</bdi>
                        <span class="row-dot" aria-hidden="true">·</span>
                        <bdi>{{ __('trainer.progress.lesson_completed', ['completed' => $row['completed']]) }}</bdi>
                        @if($row['lesson']->kind === \App\Models\Lesson::KIND_VIDEO)
                            <span class="row-dot" aria-hidden="true">·</span>
                            <bdi>{{ __('trainer.progress.lesson_watched', ['watched' => $row['watched']]) }}</bdi>
                        @endif
                    </p>
                </div>
                <div class="row-actions">
                    <a class="button button-quiet" href="{{ route('trainer.lessons.progress', [$course, $row['lesson']]) }}">{{ __('trainer.progress.open_lesson') }}</a>
                </div>
            </article>
        @empty
            <div class="empty">
                <h3>{{ __('trainer.progress.lessons_none') }}</h3>
                <p>{{ __('trainer.progress.lessons_none_body') }}</p>
            </div>
        @endforelse
    </div>
@endsection
