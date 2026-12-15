@extends('front.layout')

@section('title', $course->displayName())

@section('meta_description', __('student.lessons.meta.course', [
    'course' => $course->displayName(),
    'academy' => \App\Support\Academy::name(),
]))

@section('styles')
    {{-- The questions under the lessons, and the form that asks one. --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/course-qa.css') }}">
@endsection

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => __('student.lessons.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => $course->displayName()],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            {{-- The lessons are open because the money arrived, not because the
                 academy has answered: say both, so a student does not read the
                 lessons as a confirmed place. --}}
            @if($awaitingApproval)
                <div class="alert alert-info" role="status">{{ __('student.lessons.awaiting_approval') }}</div>
            @endif
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
                <div>
                    <h3 class="mb-1"><bdi>{{ $course->displayName() }}</bdi></h3>
                    <p class="mb-0 text-muted">
                        {{ __('student.lessons.trainer') }}: <bdi>{{ $course->Trainer->name }}</bdi>
                        <span aria-hidden="true">·</span>
                        {{ trans_choice('student.lessons.count', $lessons->count(), ['count' => $lessons->count()]) }}
                    </p>
                </div>
                {{-- How much of the course is finished, so the page answers the
                     question a student opens it with instead of leaving them to
                     count. Finishing is their own mark on each lesson, not the
                     number of pages they have looked at. --}}
                <p class="mb-0">
                    @if($lessons->isEmpty())
                        <span class="academy-status academy-status--pending">{{ __('student.lessons.new') }}</span>
                    @elseif($summary['complete'])
                        <span class="academy-status academy-status--approve">{{ __('student.lessons.finished_course') }}</span>
                    @else
                        <span class="academy-status academy-status--pending">
                            <bdi>{{ __('student.lessons.progress_done', ['done' => $summary['completed']]) }}</bdi>
                            {{ trans_choice('student.lessons.count', $summary['total'], ['count' => $summary['total']]) }}
                        </span>
                    @endif
                </p>
            </div>

            @unless($lessons->isEmpty())
                {{-- The bar, and the one lesson to open next: a student coming
                     back to a course should not have to work out where they
                     stopped. --}}
                <div class="mb-4 p-3" style="border: 1px solid #e5e5e5; border-radius: 8px; background: #f9f9ff;">
                    <p class="mb-1 text-muted small d-flex justify-content-between">
                        <span>{{ __('student.lessons.progress_heading') }}</span>
                        <span><bdi>{{ $summary['percent'] }}%</bdi></span>
                    </p>
                    <div style="height: 8px; max-width: 320px; border-radius: 999px; background: #e3eaf5; overflow: hidden"
                         role="img" aria-label="{{ __('student.lessons.progress_aria', ['percent' => $summary['percent']]) }}">
                        <span style="display: block; height: 100%; width: {{ $summary['percent'] }}%; background: #2f6fd0"></span>
                    </div>
                    <p class="mb-0 mt-2">
                        @if($summary['next'])
                            {{ __('student.lessons.continue_label') }}:
                            <a href="{{ route('student.lessons.show', $summary['next']) }}"><bdi>{{ $summary['next']->title }}</bdi></a>
                        @else
                            {{ __('student.lessons.finished_course') }}
                        @endif
                    </p>
                </div>
            @endunless

            {{-- The paper the course earns. The block is how a student finds it
                 without being told the address, and it only appears when a
                 certificate actually stands: a withdrawn one is not a prize. --}}
            @if ($certificate)
                <div class="mb-4 p-3 d-flex flex-wrap justify-content-between align-items-center"
                     style="border: 1px solid #cfe3d6; border-radius: 8px; background: #f4fbf6;">
                    <p class="mb-0">{{ __('certificates.ready') }}</p>
                    <a class="btn_1" href="{{ route('student.certificates.show', $certificate) }}">{{ __('certificates.index.open') }}</a>
                </div>
            @endif

            @if($lessons->isEmpty())
                <div class="text-center py-5 px-4" style="border: 1px dashed #e5e5e5; background: #f9f9ff;">
                    <h4>{{ __('student.lessons.empty_title') }}</h4>
                    <p class="mb-0">{{ __('student.lessons.empty_body') }}</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-stack enrollment-table">
                        <thead>
                        <tr>
                            <th scope="col">{{ __('student.lessons.column_position') }}</th>
                            <th scope="col">{{ __('student.lessons.column_lesson') }}</th>
                            <th scope="col">{{ __('student.lessons.column_kind') }}</th>
                            <th scope="col">{{ __('student.lessons.column_status') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('student.lessons.open') }}</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($lessons as $lesson)
                            @php($mine = $progress->get($lesson->id))
                            <tr>
                                <td data-label="{{ __('student.lessons.column_position') }}">{{ $lesson->position }}</td>
                                <td data-label="{{ __('student.lessons.column_lesson') }}">
                                    <a href="{{ route('student.lessons.show', $lesson) }}"><bdi>{{ $lesson->title }}</bdi></a>
                                    @if($lesson->description)
                                        <div class="text-muted small"><bdi>{{ $lesson->description }}</bdi></div>
                                    @endif
                                </td>
                                <td data-label="{{ __('student.lessons.column_kind') }}">{{ $lesson->kindLabel() }}</td>
                                <td data-label="{{ __('student.lessons.column_status') }}">
                                    @if($mine && $mine->isComplete())
                                        <span class="academy-status academy-status--approve">{{ __('student.lessons.completed') }}</span>
                                        <div class="text-muted small">{{ __('student.lessons.completed_on', ['date' => $mine->completed_at->translatedFormat('d M Y')]) }}</div>
                                    @elseif($mine)
                                        <span class="academy-status academy-status--pending">{{ __('student.lessons.opened') }}</span>
                                        <div class="text-muted small">{{ __('student.lessons.opened_on', ['date' => $mine->first_opened_at?->translatedFormat('d M Y')]) }}</div>
                                    @else
                                        <span class="academy-status academy-status--pending">{{ __('student.lessons.new') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('student.lessons.open') }}">
                                    <a class="btn_1" href="{{ route('student.lessons.show', $lesson) }}">{{ __('student.lessons.open') }}</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @include('student.partials.course-qa', ['course' => $course, 'questions' => $questions, 'lessons' => $lessons])

            <p class="mt-4 mb-0">
                <a href="{{ route('student.enrollments') }}">{{ __('student.crumb_enrollments') }}</a>
            </p>
        </div>
    </section>
@endsection
