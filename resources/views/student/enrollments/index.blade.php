@extends('front.layout')

@section('title', 'My enrollments')

@section('meta_description', 'The courses you have asked Learning Academy for, with the status of each request.')

@section('content')

    @php
        $statusLabels = __('common.status');
        $reviewLabels = [
            \App\Models\Review::PENDING => __('reviews.status_pending_short'),
            \App\Models\Review::PUBLISHED => __('reviews.status_published_short'),
            \App\Models\Review::REJECTED => __('reviews.status_rejected_short'),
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
                <form class="filter-bar filter-bar--site enrollment-filters mb-3" method="get"
                      action="{{ route('student.enrollments') }}">
                    {{-- The select is a native one here: the front script turns
                         every other select into a plugin box this page does not
                         load, so it keeps the same class as the field beside
                         it. The row, and the height of everything in it, come
                         from css/filter-bar.css. --}}
                    <input class="form-control filter-control filter-search" type="search" name="q"
                           value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('student.enrollments.search_placeholder') }}"
                           aria-label="{{ __('student.enrollments.search_placeholder') }}">
                    @include('shared.filter-selects', ['filters' => $filters, 'class' => 'form-control', 'native' => true])
                    <button class="btn btn-primary filter-control" type="submit">{{ __('common.search') }}</button>
                    @if($search !== '' || \App\Support\ListFilters::any($filters))
                        <a class="btn btn-outline-secondary filter-control"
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
                    <table class="table table-stack enrollment-table">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('student.enrollments.course') }}</th>
                            <th scope="col">{{ __('student.enrollments.category') }}</th>
                            <th scope="col">{{ __('student.enrollments.trainer') }}</th>
                            <th scope="col">{{ __('student.enrollments.requested') }}</th>
                            <th scope="col">{{ __('student.enrollments.status') }}</th>
                            <th scope="col">{{ __('reviews.column_heading') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('common.actions') }}</span></th>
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
                                        <span class="academy-status">{{ __('student.enrollments.no_longer_offered') }}</span>
                                    @else
                                        <a href="{{route('front.show', [$course->category_id, $course->id])}}">{{$course->name}}</a>
                                    @endif
                                </td>
                                <td data-label="{{ __('student.enrollments.category') }}">{{$course->Category->name}}</td>
                                <td data-label="{{ __('student.enrollments.trainer') }}">{{$course->Trainer->name}}</td>
                                <td data-label="{{ __('student.enrollments.requested') }}">{{ \App\Support\EmptyValue::of($course->requested_at ? $course->requested_at->translatedFormat('d M Y') : null) }}</td>
                                <td data-label="{{ __('student.enrollments.status') }}">
                                    <span class="academy-status academy-status--{{ $course->pivot->status }}">
                                        {{$statusLabels[$course->pivot->status] ?? $course->pivot->status}}
                                    </span>
                                    @if($course->pivot->status === 'reject')
                                        {{-- the reason the academy gave, in a box instead of a
                                             column: it is a sentence, and only a refused row has one --}}
                                        <button type="button" class="academy-table-action"
                                                data-reason-open
                                                data-reason-course="{{ $course->name }}"
                                                data-reason-text="{{ \App\Models\RejectionReason::labelFor($course->pivot->rejection_reason_en, $course->pivot->rejection_reason_ar, $course->pivot->rejection_reason) ?? __('rejection.no_reason') }}"
                                                data-reason-date="{{ $course->decided_at ? $course->decided_at->translatedFormat('d M Y') : '' }}"
                                                aria-haspopup="dialog">{{ __('rejection.why') }}</button>
                                    @endif
                                </td>
                                <td data-label="{{ __('reviews.column_heading') }}">
                                    @php($ownReview = $reviews[$course->id] ?? null)
                                    @if($course->pivot->status !== 'approve')
                                        <span class="text-muted">&mdash;</span>
                                    @else
                                        <div class="enrollment-review">
                                            @if($ownReview)
                                                <span class="academy-status academy-status--{{ $ownReview->status }}">
                                                    {{ $reviewLabels[$ownReview->status] ?? $ownReview->status }}
                                                </span>
                                            @endif
                                            <a class="academy-table-action" href="{{ route('student.reviews.edit', $course->id) }}">
                                                {{ $ownReview ? __('reviews.edit_review') : __('reviews.write_review') }}
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                @if($course->pivot->status === 'pending')
                                    <td data-label="" class="actions-cell">
                                        {{-- posted without leaving the page
                                             (public/front/js/form-ajax.js); the confirm stays
                                             for a browser without JavaScript --}}
                                        <form method="post" class="enrollment-action"
                                              action="{{route('student.enrollments.cancel', $course->id)}}"
                                              onsubmit="return confirm('{{ __('student.enrollments.cancel_confirm') }}');"
                                              data-ajax-form data-ajax-notice="enrollment-notice"
                                              data-ajax-remove="tr"
                                              data-msg-failed="{{ __('student.enrollments.cancel_failed') }}">
                                            @csrf
                                            <button type="submit" class="academy-table-action academy-table-action--danger">{{ __('student.enrollments.cancel') }}</button>
                                        </form>
                                    </td>
                                @else
                                    <td data-label="" class="actions-cell"></td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <p id="enrollments-empty" hidden>{{ __('student.enrollments.empty_after_cancel') }}</p>
            @endif
        </div>
    </section>

    {{-- The box behind the "Why?" button on a refused request. One box for the
         page: the button carries the course, the reason and the date. --}}
    <div class="modal fade enrollment-reason-modal" id="enrollment-reason-modal" tabindex="-1" role="dialog"
         aria-labelledby="enrollment-reason-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="enrollment-reason-title">{{ __('rejection.student_title') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('rejection.close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        <strong>{{ __('rejection.student_course') }}</strong>
                        <span class="d-block" data-reason-course></span>
                    </p>
                    <p class="mb-2">
                        <strong>{{ __('rejection.student_reason') }}</strong>
                        <span class="d-block" data-reason-text></span>
                    </p>
                    <p class="mb-0" data-reason-date-row>
                        <strong>{{ __('rejection.student_decided') }}</strong>
                        <span class="d-block" data-reason-date></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn_1" data-dismiss="modal">{{ __('rejection.close') }}</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
    <script src="{{ asset('js/enrollment-reason.js') }}" defer></script>
@endsection
