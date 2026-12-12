@extends('front.layout')

@section('title', 'My enrollments')

@section('meta_description', 'The courses you have asked Learning Academy for, with the status of each request.')

@section('content')

    @php
        $statusLabels = __('common.status');
        $statusClasses = ['pending' => 'badge-warning', 'approve' => 'badge-success', 'reject' => 'badge-danger'];
        $reviewLabels = [
            \App\Models\Review::PENDING => __('reviews.status_pending_short'),
            \App\Models\Review::PUBLISHED => __('reviews.status_published_short'),
            \App\Models\Review::REJECTED => __('reviews.status_rejected_short'),
        ];
        $reviewClasses = [
            \App\Models\Review::PENDING => 'badge-warning',
            \App\Models\Review::PUBLISHED => 'badge-success',
            \App\Models\Review::REJECTED => 'badge-danger',
        ];
    @endphp

    @include('front.inc.breadcrumb', [
        'heading' => __('student.enrollments.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_enrollments')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3>{{$student->name}}</h3>
                    <p class="mb-0">{{$student->email}}</p>
                </div>
            </div>

            @if(session('status'))
                <div class="alert alert-success">{{session('status')}}</div>
            @endif

            @include('front.inc.errors')

            @if($hasAny)
                {{-- Narrow the student's own list: the state of each request, and a
                     search over the course names. --}}
                <form class="enrollment-filters d-flex flex-wrap align-items-center gap-2 mb-3" method="get"
                      action="{{ route('student.enrollments') }}">
                    {{-- The select is a native one here: the front script turns
                         every other select into a plugin box this page does not
                         load. --}}
                    <style>
                        .enrollment-filters .enrollment-filter { flex: 0 1 220px; min-width: 160px; }
                    </style>
                    <input class="form-control" style="max-width: 280px" type="search" name="q"
                           value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('student.enrollments.search_placeholder') }}"
                           aria-label="{{ __('student.enrollments.search_placeholder') }}">
                    {{-- The front stylesheet dresses .form-select for the
                         nice-select plugin, so the plain select uses the same
                         class as the field beside it. --}}
                    <span class="enrollment-filter">
                        @include('shared.filter-selects', ['filters' => $filters, 'class' => 'form-control', 'native' => true])
                    </span>
                    <button class="btn btn-sm btn-primary" type="submit">{{ __('common.search') }}</button>
                    @if($search !== '' || \App\Support\ListFilters::any($filters))
                        <a class="btn btn-sm btn-outline-secondary"
                           href="{{ route('student.enrollments') }}">{{ __('common.filter.clear') }}</a>
                    @endif
                </form>
            @endif

            @if($courses->isEmpty())
                @if($hasAny)
                    <div class="text-center py-5 px-4" style="border: 1px dashed #e5e5e5; background: #f9f9ff;">
                        <h4>{{ __('common.filter.no_match') }}</h4>
                        <p class="mb-4">{{ __('student.enrollments.empty_filtered') }}</p>
                        <a class="btn_1" href="{{ route('student.enrollments') }}">{{ __('common.filter.clear') }}</a>
                    </div>
                @else
                    <div class="text-center py-5 px-4" style="border: 1px dashed #e5e5e5; background: #f9f9ff;">
                        <h4>{{ __('student.enrollments.empty_title') }}</h4>
                        <p class="mb-4">{{ __('student.enrollments.empty_body') }}</p>
                        <a class="btn_1" href="{{route('front.homepage')}}">{{ __('student.enrollments.browse') }}</a>
                    </div>
                @endif
            @else
                <p id="enrollment-notice" class="mb-3" role="status" aria-live="polite"></p>

                <div class="table-responsive">
                    <table class="table table-stack">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('student.enrollments.course') }}</th>
                            <th scope="col">{{ __('student.enrollments.category') }}</th>
                            <th scope="col">{{ __('student.enrollments.trainer') }}</th>
                            <th scope="col">{{ __('student.enrollments.requested') }}</th>
                            <th scope="col">{{ __('student.enrollments.status') }}</th>
                            <th scope="col">{{ __('reviews.column_heading') }}</th>
                            <th scope="col"></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($courses as $course)
                            <tr>
                                <td>{{$loop->iteration}}</td>
                                <td data-label="{{ __('student.enrollments.course') }}">
                                    @if($course->archived_at)
                                        {{-- the course is off the public site, so there is no page to link to.
                                             The enrolment itself is history and stays. --}}
                                        {{$course->name}}
                                        <span class="badge badge-secondary">{{ __('student.enrollments.no_longer_offered') }}</span>
                                    @else
                                        <a href="{{route('front.show', [$course->category_id, $course->id])}}">{{$course->name}}</a>
                                    @endif
                                </td>
                                <td data-label="{{ __('student.enrollments.category') }}">{{$course->Category->name}}</td>
                                <td data-label="{{ __('student.enrollments.trainer') }}">{{$course->Trainer->name}}</td>
                                <td data-label="{{ __('student.enrollments.requested') }}">{{$course->requested_at ? $course->requested_at->translatedFormat('d M Y') : __('common.not_recorded')}}</td>
                                <td data-label="{{ __('student.enrollments.status') }}">
                                    <span class="badge {{$statusClasses[$course->pivot->status] ?? 'badge-secondary'}}">
                                        {{$statusLabels[$course->pivot->status] ?? $course->pivot->status}}
                                    </span>
                                </td>
                                <td data-label="{{ __('reviews.column_heading') }}">
                                    @php($ownReview = $reviews[$course->id] ?? null)
                                    @if($course->pivot->status !== 'approve')
                                        <span class="text-muted">&mdash;</span>
                                    @elseif($ownReview)
                                        <span class="badge {{ $reviewClasses[$ownReview->status] ?? 'badge-secondary' }}">
                                            {{ $reviewLabels[$ownReview->status] ?? $ownReview->status }}
                                        </span>
                                        <a class="d-block small mt-1" href="{{ route('student.reviews.edit', $course->id) }}">
                                            {{ __('reviews.edit_review') }}
                                        </a>
                                    @else
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('student.reviews.edit', $course->id) }}">
                                            {{ __('reviews.write_review') }}
                                        </a>
                                    @endif
                                </td>
                                <td data-label="" class="actions-cell">
                                    @if($course->pivot->status === 'pending')
                                        {{-- posted without leaving the page
                                             (public/front/js/form-ajax.js); the confirm stays
                                             for a browser without JavaScript --}}
                                        <form method="post"
                                              action="{{route('student.enrollments.cancel', $course->id)}}"
                                              onsubmit="return confirm('{{ __('student.enrollments.cancel_confirm') }}');"
                                              data-ajax-form data-ajax-notice="enrollment-notice"
                                              data-ajax-remove="tr"
                                              data-msg-failed="{{ __('student.enrollments.cancel_failed') }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('student.enrollments.cancel') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <p id="enrollments-empty" hidden>{{ __('student.enrollments.empty_after_cancel') }}</p>
            @endif
        </div>
    </section>

@endsection
