@extends('trainer.layout')
@section('title', __('trainer.course.meta_title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">{{ __('trainer.course.back') }}</a>
    <section class="hero">
        <div><p class="eyebrow">{{ __('trainer.course.eyebrow') }}</p><h1><bdi>{{ $course->displayName() }}</bdi></h1><p><bdi>{{ $course->small_desc }}</bdi></p></div>
        <span class="pill pill-light">{{ $students->total() }} {{ __('trainer.course.enrolled') }}</span>
    </section>
    {{-- One heading, and beside it the work this course still has waiting, so
         the page can send the trainer straight to it. --}}
    {{-- The course's lessons are their own page: a trainer writes them far less
         often than they read the roster, and mixing the two put a form in the
         middle of a list. --}}
    <div class="section-heading">
        <div><h2 id="lessons-heading">{{ __('trainer.lessons.heading') }}</h2></div>
        <div class="roster-tools">
            <a class="button button-primary" href="{{ route('trainer.lessons.index', $course) }}">{{ __('trainer.lessons.heading') }}</a>
        </div>
    </div>
    <p class="roster-note">{{ __('trainer.lessons.intro') }}</p>
    <div class="section-heading">
        <div><h2 id="students-heading">{{ __('trainer.course.students') }}</h2></div>
        <div class="roster-tools">
            <div class="waiting-note">
                @if($waiting)
                    <span class="pill pill-pending">{{ __('trainer.course.waiting', ['count' => $waiting]) }}</span>
                    <a class="button button-quiet" href="{{ route('trainer.dashboard', ['course' => $course->id]) }}#requests">{{ __('trainer.course.review_waiting') }} <span aria-hidden="true">↓</span></a>
                @else
                    <span class="muted">{{ __('trainer.course.waiting_none') }}</span>
                @endif
            </div>
            {{-- What the class has done with the lessons: who opened each one,
                 how far they got, who finished and who has gone quiet. There are
                 no live sessions, so this is the register. --}}
            <a class="button button-primary" href="{{ route('trainer.courses.progress', $course) }}">{{ __('trainer.progress.meta_title') }}</a>
            {{-- What the course has handed out: the certificates its students
                 earned by finishing the lessons. Read only, like the register. --}}
            <a class="button button-quiet" href="{{ route('trainer.courses.certificates', $course) }}">{{ __('certificates.trainer.meta_title') }}</a>
            {{-- The list as a spreadsheet, for a trainer who works outside the
                 page: the same confirmed places, with the approval date. --}}
            <a class="button button-quiet" href="{{ route('trainer.courses.export', $course) }}">{{ __('trainer.course.export') }}</a>
        </div>
    </div>
    {{-- What this list is, in one line: the places that are confirmed, and
         where the requests still waiting are answered. --}}
    <p class="roster-note">{{ __('trainer.course.intro') }}</p>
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
                {{-- Taking a student off the course gives their place back. The
                     browser asks first, because the enrolment goes and the
                     removal is recorded. Only a trainer the admin has granted
                     the ability sees this: everyone else has no button, and
                     the server refuses the request if one is sent anyway. --}}
                @can('removeStudent', $course)
                    <form class="row-actions" method="post"
                          action="{{ route('trainer.courses.remove', [$course, $student->id]) }}"
                          onsubmit="return confirm('{{ __('trainer.course.remove_confirm') }}');">
                        @csrf
                        @if($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        @if($students->currentPage() > 1)
                            <input type="hidden" name="page" value="{{ $students->currentPage() }}">
                        @endif
                        <button class="button button-quiet button-danger" type="submit">{{ __('trainer.course.remove') }}</button>
                    </form>
                @endcan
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
    @if($rosterCount)
        {{-- One message to the whole class. The count is said before anything
             is sent, so the trainer knows how many inboxes it reaches. --}}
        <section class="card compose" aria-labelledby="compose-heading">
            <h2 id="compose-heading">{{ __('trainer.course.email_heading') }}</h2>
            <p class="muted">{{ __('trainer.course.email_intro', ['count' => $rosterCount]) }}</p>
            <form class="form-stack compose-form" method="post" action="{{ route('trainer.courses.email', $course) }}">
                @csrf
                <label for="subject">{{ __('trainer.course.email_subject') }}</label>
                <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="150" required @error('subject') aria-invalid="true" @enderror>
                <label for="message">{{ __('trainer.course.email_message') }}</label>
                <textarea id="message" name="message" rows="6" maxlength="2000" required @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                <button class="button button-primary" type="submit">{{ __('trainer.course.email_send') }}</button>
            </form>
        </section>
    @endif

    @include('trainer.partials.course-qa', ['course' => $course, 'questions' => $questions])
@endsection
