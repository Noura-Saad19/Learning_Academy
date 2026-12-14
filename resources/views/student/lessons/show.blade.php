@extends('front.layout')

@section('title', $lesson->title)

@section('meta_description', __('student.lessons.meta.course', [
    'course' => $course->displayName(),
    'academy' => \App\Support\Academy::name(),
]))

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => $lesson->title,
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => $course->displayName(), 'url' => route('student.courses.show', $course)],
            ['label' => $lesson->title],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            @if(session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            <div class="row">
                <div class="col-lg-8">
                    <h3 class="mb-2"><bdi>{{ $lesson->title }}</bdi></h3>
                    @if($lesson->description)
                        <p class="text-muted"><bdi>{{ $lesson->description }}</bdi></p>
                    @endif

                    {{-- The content is one of four things, and the page renders the
                         one this lesson carries. A video comes from the private
                         route, which is the only place the bytes exist for a
                         student; the browser asks for ranges of it as it plays. --}}
                    @if($lesson->kind === \App\Models\Lesson::KIND_VIDEO)
                        <video id="lesson-player" controls preload="metadata" playsinline
                               style="width:100%; max-height:520px; background:#000; border-radius:8px"
                               src="{{ route('student.lessons.content', $lesson) }}">
                            {{-- Shown when the browser cannot play the file at all. --}}
                            <a href="{{ route('student.lessons.content', ['lesson' => $lesson, 'download' => 1]) }}">{{ __('student.lessons.download') }}</a>
                        </video>
                        @include('student.partials.lesson-position-script', ['lesson' => $lesson])
                    @elseif($lesson->kind === \App\Models\Lesson::KIND_EXTERNAL)
                        @php($video = \App\Support\ExternalVideo::parse($lesson->external_url))
                        @if($video !== null)
                            <div style="position:relative; padding-top:56.25%; border-radius:8px; overflow:hidden; background:#000">
                                <iframe src="{{ $video['embed'] }}" title="{{ $lesson->title }}"
                                        style="position:absolute; inset:0; width:100%; height:100%; border:0"
                                        allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture"
                                        referrerpolicy="strict-origin-when-cross-origin" loading="lazy" allowfullscreen></iframe>
                            </div>
                            <p class="text-muted small mt-2">{{ __('student.lessons.external_hint', ['provider' => ucfirst($video['provider'])]) }}</p>
                        @endif
                    @elseif($lesson->kind === \App\Models\Lesson::KIND_FILE)
                        <div class="p-4" style="border: 1px solid #e5e5e5; border-radius: 8px; background: #f9f9ff;">
                            <p class="mb-2"><bdi>{{ $lesson->content_name }}</bdi></p>
                            <a class="btn_1" href="{{ route('student.lessons.content', $lesson) }}">{{ __('student.lessons.view_file') }}</a>
                            <a class="btn_1" style="background:#fff; color:#1b2a4a; border:1px solid #1b2a4a"
                               href="{{ route('student.lessons.content', ['lesson' => $lesson, 'download' => 1]) }}">{{ __('student.lessons.download') }}</a>
                            <p class="text-muted small mt-3 mb-0">{{ __('student.lessons.file_hint') }}</p>
                        </div>
                    @elseif($lesson->kind === \App\Models\Lesson::KIND_TEXT)
                        <div class="p-4" style="border: 1px solid #e5e5e5; border-radius: 8px; background: #f9f9ff;">
                            <h5 class="mb-3">{{ __('student.lessons.notes') }}</h5>
                            <div style="white-space: pre-line"><bdi>{{ $lesson->body }}</bdi></div>
                        </div>
                    @endif

                    {{-- Finishing a lesson is the student's own word, and it is
                         what a certificate will be built on, so it is a button
                         rather than something the page decides from a visit.
                         Marking it by mistake is undoable here, without asking
                         the trainer. --}}
                    <div class="mt-4 p-4" style="border: 1px solid #e5e5e5; border-radius: 8px; background: #f9f9ff;">
                        @if($progress->isComplete())
                            <p class="mb-3">
                                <span class="academy-status academy-status--approve">{{ __('student.lessons.completed') }}</span>
                                <span class="text-muted small">{{ __('student.lessons.completed_on', ['date' => $progress->completed_at->translatedFormat('d M Y')]) }}</span>
                            </p>
                        @else
                            <p class="mb-3 text-muted small">{{ __('student.lessons.mark_complete_hint') }}</p>
                        @endif
                        {{-- The button and the evidence sit on one line: the mark
                             is the student's to give, and how far they watched
                             is there for them to see beside it. --}}
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
                            @if($progress->isComplete())
                                <form method="post" action="{{ route('student.lessons.incomplete', $lesson) }}">
                                    @csrf
                                    <button class="btn_1" type="submit" style="background: #fff; color: #1b2a4a; border: 1px solid #1b2a4a">{{ __('student.lessons.mark_incomplete') }}</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('student.lessons.complete', $lesson) }}">
                                    @csrf
                                    <button class="btn_1" type="submit">{{ __('student.lessons.mark_complete') }}</button>
                                </form>
                            @endif
                            @if($lesson->kind === \App\Models\Lesson::KIND_VIDEO && $progress->watchedShare() !== null)
                                <span class="text-muted small">
                                    <bdi>{{ __('student.lessons.watched_to', [
                                        'position' => \App\Support\CourseProgress::clock($progress->furthest_seconds),
                                        'duration' => \App\Support\CourseProgress::clock($progress->duration_seconds),
                                    ]) }}</bdi>
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- The lessons either side of this one, so a course can be read
                         in order without going back to the list between each. --}}
                    <div class="d-flex justify-content-between mt-4">
                        <span>
                            @if($previous)
                                <a href="{{ route('student.lessons.show', $previous) }}">← {{ __('student.lessons.previous') }}: <bdi>{{ $previous->title }}</bdi></a>
                            @endif
                        </span>
                        <span>
                            @if($next)
                                <a href="{{ route('student.lessons.show', $next) }}">{{ __('student.lessons.next') }}: <bdi>{{ $next->title }}</bdi> →</a>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="p-4" style="border: 1px solid #e5e5e5; border-radius: 8px;">
                        <p class="mb-2 text-muted small">{{ __('student.lessons.column_kind') }}</p>
                        <p>{{ $lesson->kindLabel() }}</p>
                        <p class="mb-2 text-muted small">{{ __('student.lessons.trainer') }}</p>
                        <p><bdi>{{ $course->Trainer->name ?? '' }}</bdi></p>
                        @if($progress->isComplete())
                            <p class="mb-2 text-muted small">{{ __('student.lessons.completed_on', ['date' => $progress->completed_at->translatedFormat('d M Y')]) }}</p>
                        @endif
                        @if($progress->first_opened_at)
                            <p class="mb-0 text-muted small">
                                {{ __('student.lessons.opened_on', ['date' => $progress->first_opened_at->translatedFormat('d M Y')]) }}
                            </p>
                        @endif
                    </div>
                    <p class="mt-3"><a href="{{ route('student.courses.show', $course) }}">{{ __('student.lessons.back_to_course') }}</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection
