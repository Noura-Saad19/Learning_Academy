@extends('front.layout')

@section('title', $course->name)

@section('meta_description', __('student.lessons.meta.course', [
    'course' => $course->name,
    'academy' => \App\Support\Academy::name(),
]))

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => __('student.lessons.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => $course->name],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
                <div>
                    <h3 class="mb-1"><bdi>{{ $course->name }}</bdi></h3>
                    <p class="mb-0 text-muted">
                        {{ __('student.lessons.trainer') }}: <bdi>{{ $course->Trainer->name }}</bdi>
                        <span aria-hidden="true">·</span>
                        {{ trans_choice('student.lessons.count', $lessons->count(), ['count' => $lessons->count()]) }}
                    </p>
                </div>
                {{-- What is left to read, so the page answers the question a
                     student opens it with instead of leaving them to count. --}}
                <p class="mb-0">
                    @if($lessons->isEmpty())
                        <span class="academy-status academy-status--pending">{{ __('student.lessons.new') }}</span>
                    @elseif($unopenedCount === 0)
                        <span class="academy-status academy-status--approve">{{ __('student.lessons.all_opened') }}</span>
                    @else
                        <span class="academy-status academy-status--pending">{{ trans_choice('student.lessons.unopened', $unopenedCount, ['count' => $unopenedCount]) }}</span>
                    @endif
                </p>
            </div>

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
                            @php($open = $opens->get($lesson->id))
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
                                    @if($open)
                                        <span class="academy-status academy-status--approve">{{ __('student.lessons.opened') }}</span>
                                        <div class="text-muted small">{{ __('student.lessons.opened_on', ['date' => $open->first_opened_at?->translatedFormat('d M Y')]) }}</div>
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

            <p class="mt-4 mb-0">
                <a href="{{ route('student.enrollments') }}">{{ __('student.crumb_enrollments') }}</a>
            </p>
        </div>
    </section>
@endsection
