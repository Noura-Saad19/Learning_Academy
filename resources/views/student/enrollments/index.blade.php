@extends('front.layout')

@section('title', 'My enrollments')

@section('meta_description', __('student.meta.enrollments', ['academy' => \App\Support\Academy::name()]))

@section('content')

    @php
        $statusLabels = __('common.status');
        $filtered = $search !== '' || \App\Support\ListFilters::any($filters);
        $reviewLabels = [
            \App\Models\Review::PENDING => __('reviews.status_pending_short'),
            \App\Models\Review::PUBLISHED => __('reviews.status_published_short'),
            \App\Models\Review::REJECTED => __('reviews.status_rejected_short'),
        ];
    @endphp

    @include('student.partials.breadcrumb', [
        'heading' => __('student.enrollments.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments')],
        ],
    ])

    @if($waitingList->isNotEmpty())
        {{-- A place in a queue is not an enrolment, so it is not in the list
             below: the courses this student is waiting for are shown first,
             with where they stand in each queue. --}}
        <section class="section_padding pb-0">
            <div class="container">
                <h3>{{ __('waiting_list.student.heading') }}</h3>
                <p>{{ __('waiting_list.student.intro') }}</p>

                <div class="table-responsive">
                    <table class="table table-stack enrollment-table">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('student.enrollments.course') }}</th>
                            <th scope="col">{{ __('waiting_list.student.th_place') }}</th>
                            <th scope="col">{{ __('waiting_list.student.th_state') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('common.actions') }}</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($waitingList as $entry)
                            @php
                                $queueCourse = $entry->course;
                                $position = $queuePositions[$entry->id] ?? null;
                                $size = $queueSizes[$entry->course_id] ?? null;
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td data-label="{{ __('student.enrollments.course') }}">
                                    @if($queueCourse !== null && ! $queueCourse->archived_at)
                                        <a href="{{ route('front.show', [$queueCourse->category_id, $queueCourse->id]) }}">{{ optional($queueCourse)->name }}</a>
                                    @else
                                        {{ optional($queueCourse)->name }}
                                        <span class="academy-status">{{ __('student.enrollments.no_longer_offered') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('waiting_list.student.th_place') }}">
                                    @if($position !== null && $size !== null)
                                        {{ __('waiting_list.student.position', ['position' => $position, 'total' => $size]) }}
                                    @else
                                        {{ \App\Support\EmptyValue::DASH }}
                                    @endif
                                    <span class="cell-muted">{{ __('waiting_list.student.joined', ['date' => $entry->joined_at->translatedFormat('d M Y')]) }}</span>
                                </td>
                                <td data-label="{{ __('waiting_list.student.th_state') }}">
                                    <span class="academy-status academy-status--{{ $entry->status }}">{{ __('waiting_list.states.'.$entry->status) }}</span>
                                    @if($entry->isLiveOffer())
                                        <span class="waiting">{{ __('waiting_list.student.held_until', ['deadline' => $entry->offer_expires_at->translatedFormat('d M Y, H:i')]) }}</span>
                                    @elseif($entry->ended_at)
                                        <span class="cell-muted">{{ __('waiting_list.student.ended_on', ['date' => $entry->ended_at->translatedFormat('d M Y')]) }}</span>
                                    @endif
                                </td>
                                <td class="text-end actions-cell" data-label="{{ __('common.actions') }}">
                                    <div class="enrollment-actions">
                                        @if($entry->isLiveOffer())
                                            <form method="post" action="{{ route('student.waiting-list.claim', $entry->course_id) }}">
                                                @csrf
                                                <button type="submit" class="academy-table-action">{{ __('waiting_list.student.claim') }}</button>
                                            </form>
                                        @endif

                                        @if($entry->isInQueue())
                                            <form method="post" action="{{ route('student.waiting-list.leave', $entry->course_id) }}">
                                                @csrf
                                                <button type="submit" class="academy-table-action">{{ __('waiting_list.student.leave') }}</button>
                                            </form>
                                        @elseif($queueCourse !== null && ! $queueCourse->archived_at)
                                            <form method="post" action="{{ route('student.waiting-list.join', $entry->course_id) }}">
                                                @csrf
                                                <input type="hidden" name="from" value="{{ \App\Models\WaitingListEntry::SOURCE_ENROLLMENTS }}">
                                                <button type="submit" class="academy-table-action">{{ __('waiting_list.student.join_again') }}</button>
                                            </form>
                                        @endif

                                        @if($queueCourse !== null && ! $queueCourse->archived_at)
                                            <a class="academy-table-action" href="{{ route('front.show', [$queueCourse->category_id, $queueCourse->id]) }}">{{ __('waiting_list.student.open_course') }}</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    {{-- The list answers a search or a filter in place. The form below is an
         ordinary GET form and still submits without JavaScript; when the
         script is there (public/js/list-search.js) it swaps the results block
         and keeps the address in step, so a refresh or a shared link keeps the
         filters. --}}
    <section class="section_padding">
        <div class="container" id="enrollments-listing" data-ajax-list>

            @if(session('status'))
                <div class="alert alert-success">{{session('status')}}</div>
            @endif

            @include('front.inc.errors')

            @if($hasAny)
                {{-- Narrow the student's own list: the state of each request, and a
                     search over the course names. --}}
                <form class="filter-bar filter-bar--site enrollment-filters mb-3" method="get"
                      action="{{ route('student.enrollments') }}" data-list-form>
                    {{-- The select is a native one here: the front script turns
                         every other select into a plugin box this page does not
                         load. It carries filter-select as well as filter-control
                         so the bar gives it a select's width instead of the
                         full width a plain form control asks for, which is what
                         put the field, the select and the button on three lines.
                         The row, and the height of everything in it, come from
                         css/filter-bar.css. --}}
                    <input class="form-control filter-control filter-search" type="search" name="q"
                           value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('student.enrollments.search_placeholder') }}"
                           aria-label="{{ __('student.enrollments.search_placeholder') }}">
                    @include('shared.filter-selects', ['filters' => $filters, 'class' => 'form-control filter-select', 'native' => true])
                    {{-- Search and Clear travel together when the bar wraps, so
                         the button is never left on a line of its own. --}}
                    <span class="filter-actions">
                        <button class="btn btn-primary filter-control" type="submit">{{ __('common.search') }}</button>
                        {{-- Clear is always in the bar so the script can reveal it
                             after a search without redrawing the whole page; it is
                             hidden while nothing is filtered. --}}
                        <a class="btn btn-outline-secondary filter-control" data-list-clear data-list-link
                           @if(!$filtered) hidden @endif
                           href="{{ route('student.enrollments') }}">{{ __('common.filter.clear') }}</a>
                    </span>
                </form>
            @endif

            <p id="enrollments-list-notice" data-list-notice class="mb-0" role="status" aria-live="polite"></p>

            <div data-list-part="results" tabindex="-1">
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
                                <th scope="col">{{ __('student.enrollments.payment') }}</th>
                                <th scope="col">{{ __('reviews.column_heading') }}</th>
                                <th scope="col" class="actions-cell">{{ __('common.actions') }}</th>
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
                                            {{$course->displayName()}}
                                            <span class="academy-status">{{ __('student.enrollments.no_longer_offered') }}</span>
                                        @else
                                            <a href="{{route('front.show', [$course->category_id, $course->id])}}">{{$course->displayName()}}</a>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('student.enrollments.category') }}">{{$course->Category->displayName()}}</td>
                                    <td data-label="{{ __('student.enrollments.trainer') }}">{{$course->Trainer->name}}</td>
                                    <td data-label="{{ __('student.enrollments.requested') }}">{{ \App\Support\EmptyValue::of($course->requested_at ? $course->requested_at->translatedFormat('d M Y') : null) }}</td>
                                    <td data-label="{{ __('student.enrollments.status') }}">
                                        <span class="academy-status academy-status--{{ $course->pivot->status }}">
                                            {{$statusLabels[$course->pivot->status] ?? $course->pivot->status}}
                                        </span>
                                    </td>
                                <td data-label="{{ __('student.enrollments.payment') }}">
                                    @php($money = $payments[$course->pivot->id] ?? null)
                                    @if ($money)
                                        <span class="academy-status academy-status--{{ $money->state() }}">{{ $money->stateLabel() }}</span>
                                    @elseif ((int) $course->price === 0)
                                        {{-- a course that costs nothing has no payment row and never will:
                                             saying so is clearer than an empty cell --}}
                                        <span class="academy-status academy-status--paid">{{ __('student.enrollments.free') }}</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                    <td data-label="{{ __('reviews.column_heading') }}">
                                        @php($ownReview = $reviews[$course->id] ?? null)
                                        @if($course->pivot->status !== 'approve')
                                            <span class="text-muted">&mdash;</span>
                                        @else
                                            @if($ownReview)
                                                <span class="academy-status academy-status--{{ $ownReview->status }}">
                                                    {{ $reviewLabels[$ownReview->status] ?? $ownReview->status }}
                                                </span>
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        @endif
                                    </td>
                                    {{-- Every action this row offers, in one cell and on one
                                         line: the state of the request stays in the columns
                                         above it, and the row does not grow tall because a
                                         button landed under a badge. --}}
                                    <td class="actions-cell" data-label="{{ __('common.actions') }}">
                                        <div class="enrollment-actions">
                                            @if ($money !== null && $money->canBePaid())
                                                <a class="academy-table-action" href="{{ $money->payUrl() }}">{{ __('student.enrollments.pay_now') }}</a>
                                            @endif

                                            @if($course->pivot->status === 'reject')
                                                {{-- the reason the academy gave, in a box instead of a
                                                     column: it is a sentence, and only a refused row has one --}}
                                                <button type="button" class="academy-table-action"
                                                        data-reason-open
                                                        data-reason-course="{{ $course->displayName() }}"
                                                        data-reason-text="{{ \App\Models\RejectionReason::labelFor($course->pivot->rejection_reason_en, $course->pivot->rejection_reason_ar, $course->pivot->rejection_reason) ?? __('rejection.no_reason') }}"
                                                        data-reason-date="{{ $course->decided_at ? $course->decided_at->translatedFormat('d M Y') : '' }}"
                                                        aria-haspopup="dialog">{{ __('rejection.why') }}</button>
                                            @elseif($course->pivot->status === 'approve')
                                                {{-- A review the academy has decided is closed to
                                                     editing, published or rejected: the row offers
                                                     nothing to change, and says why. --}}
                                                @if($ownReview === null || $ownReview->status === \App\Models\Review::PENDING)
                                                    <a class="academy-table-action" href="{{ route('student.reviews.edit', $course->id) }}">
                                                        {{ $ownReview ? __('reviews.edit_review') : __('reviews.write_review') }}
                                                    </a>
                                                @elseif($ownReview->status === \App\Models\Review::REJECTED)
                                                    {{-- The reason the academy gave, so the next review
                                                         can be written differently. A refusal from before
                                                         the reason was asked for has none, and the row
                                                         says that rather than pretending. --}}
                                                    @if (filled($ownReview->rejection_reason))
                                                        <span class="form-hint">{{ __('reviews.rejected_reason', ['reason' => $ownReview->rejection_reason]) }}</span>
                                                    @else
                                                        <span class="form-hint">{{ __('reviews.rejected_locked') }}</span>
                                                    @endif
                                                @endif

                                                {{-- The lessons are for a place that is confirmed.
                                                     Archiving a course takes it off the catalogue and
                                                     stops new enrolments; it does not end the course
                                                     for the students already on it, who paid for it
                                                     and are working through it. --}}
                                                <a class="academy-table-action" href="{{ route('student.courses.show', $course->id) }}">{{ __('student.lessons.heading') }}</a>
                                            @endif

                                            @if($course->pivot->status === 'pending')
                                                {{-- posted without leaving the page
                                                     (public/front/js/form-ajax.js); the question
                                                     before it is the page's own modal
                                                     (public/front/js/confirm-cancel.js) --}}
                                                <form method="post" class="enrollment-action"
                                                      action="{{route('student.enrollments.cancel', $course->id)}}"
                                                      data-confirm-cancel data-course="{{ $course->displayName() }}"
                                                      data-ajax-form data-ajax-notice="enrollment-notice"
                                                      data-ajax-remove="tr"
                                                      data-msg-failed="{{ __('student.enrollments.cancel_failed') }}">
                                                    @csrf
                                                    <button type="submit" class="academy-table-action academy-table-action--danger">{{ __('student.enrollments.cancel') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p id="enrollments-empty" hidden>{{ __('student.enrollments.empty_after_cancel') }}</p>
                @endif
            </div>
        </div>

        {{-- The question before a request is cancelled. It sits outside the
             block a search replaces, so it is never thrown away and redrawn. --}}
        <div class="modal fade" id="cancel-request-modal" tabindex="-1" role="dialog"
             aria-labelledby="cancel-request-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancel-request-title">
                            {{ __('student.enrollments.cancel_title') }} <bdi data-cancel-course></bdi>
                        </h5>
                        <button type="button" class="close" data-dismiss="modal"
                                aria-label="{{ __('student.enrollments.cancel_modal_close') }}">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">{{ __('student.enrollments.cancel_body') }}</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            {{ __('student.enrollments.cancel_modal_keep') }}
                        </button>
                        <button type="button" class="btn btn-danger" data-cancel-confirm>
                            {{ __('student.enrollments.cancel_modal_confirm') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        {{-- Why a request was refused: the sentence the academy gave, in a box
             rather than a column, opened by the Why? button on the row. --}}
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
    </section>

@endsection

@section('styles')
    {{-- the header of the cancel question: the title never runs into the close
         button, in either direction --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/confirm-modal.css') }}">
@endsection

@section('scripts')
    <script src="{{\App\Support\Asset::url('js/list-search.js')}}"></script>
    <script src="{{\App\Support\Asset::url('front/js/confirm-cancel.js')}}"></script>
    <script src="{{ \App\Support\Asset::url('js/enrollment-reason.js') }}" defer></script>
@endsection
