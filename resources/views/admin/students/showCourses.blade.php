@extends('admin.layout')
@section('content')
    @php
        // The three states a course request can be in, in the page language.
        $statusLabels = __('common.status');
    @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.show_courses_title') }}</h6>
        <div>
            <a class="btn btn-info" href="{{route('admin.students.addCourse',$student_id)}}">{{ __('admin.students.assign_course') }}</a>

            <a class="btn btn-primary" href="{{route('admin.students.index')}}">{{ __('admin.students.back') }}</a>

        </div>
          </div>

    {{-- One student's own courses, narrowed by the state of each request. --}}
    <form class="filter-bar mb-3" method="get" action="{{ route('admin.students.showCourses', $student_id) }}">
        @include('shared.filter-selects', ['filters' => $filters])
        @include('admin.inc.search-button')
        @if(\App\Support\ListFilters::any($filters))
            <a class="btn btn-outline-secondary filter-control"
               href="{{ route('admin.students.showCourses', $student_id) }}">{{ __('common.filter.clear') }}</a>
        @endif
    </form>

    <div class="table-responsive">
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if(\App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a href="{{ route('admin.students.showCourses', $student_id) }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_courses') }}</strong>
                    {{ __('admin.students.no_courses_yet') }}
                    <a href="{{route('admin.students.addCourse',$student_id)}}">{{ __('admin.empty.assign_one') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.students.name') }}</th>
            <th scope="col">{{ __('common.status_label') }}</th>
            <th scope="col">{{ __('admin.requests.th_payment') }}</th>
            <th scope="col" class="text-end">{{ __('admin.students.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($courses as $course)
            <tr>
                <td>{{$loop->iteration}}</td>
                <td data-label="{{ __('admin.students.course') }}">
                    {{$course->name}}
                    @if($course->archived_at)
                        {{-- the enrolment stays: an archived course is off the site, not deleted --}}
                        <span class="academy-status">{{ __('admin.courses.archived_badge') }}</span>
                    @endif
                </td>
                <td data-label="{{ __('common.status_label') }}">
                    <span class="academy-status academy-status--{{ $course->pivot->status }}">{{ $statusLabels[$course->pivot->status] ?? ucfirst($course->pivot->status) }}</span>
                </td>
                <td data-label="{{ __('admin.requests.th_payment') }}">
                    @php($money = $payments[$course->pivot->id] ?? null)
                    @if ($money)
                        {{-- the money is the academy's to see here too: a student can be
                             approved and still owe the fee --}}
                        <span class="academy-status academy-status--{{ $money->state() }}">{{ $money->stateLabel() }}</span>
                        <span class="cell-muted">{{ $money->formattedAmount() }}</span>
                        @if ($money->source === \App\Models\Payment::SOURCE_MANUAL)
                            {{-- Money taken at the desk says how it came in, so the row
                                 can be matched to a receipt or a bank line. --}}
                            <span class="manual-payment__source">
                                {{ __('admin.payments.methods.'.$money->method) }}@if (filled($money->reference)) &middot; {{ $money->reference }}@endif
                            </span>
                        @endif
                        @if ($money->trainer_amount !== null)
                            {{-- Who the money belongs to, as it was quoted for this
                                 place: the trainer's price whole, the academy's
                                 share less whatever a code took off. --}}
                            @php($split = \App\Support\CourseFee::split(
                                (int) $money->trainer_amount,
                                (int) $money->commission_amount,
                                $money->couponDiscount(),
                                (int) $money->amount,
                                optional(optional($money->redemption)->coupon)->issuer() ?? 'academy'))
                            <span class="cell-muted d-block">
                                {{ __('admin.commission.split', [
                                    'trainer' => \App\Support\Money::minor($split['trainer']),
                                    'academy' => \App\Support\Money::minor($split['academy']),
                                ]) }}
                            </span>
                        @endif
                    @else
                        <span class="cell-muted">{{ __('admin.requests.no_payment') }}</span>
                    @endif

                    @if ($money !== null && $money->isSettled())
                        {{-- The invoice for money that has come in. It is issued
                             once, and the row links to it afterwards. --}}
                        @php($invoice = \App\Models\Invoice::where('payment_id', $money->id)->first())
                        @if ($invoice)
                            <a class="manual-payment__source" href="{{ route('admin.invoices.show', $invoice->id) }}">{{ $invoice->number }}</a>
                        @else
                            <form method="POST" action="{{ route('admin.students.issueInvoice', [$student_id, $course->id]) }}">
                                @csrf
                                <button type="submit" class="academy-table-action">{{ __('invoices.admin.issue') }}</button>
                            </form>
                        @endif
                    @endif

                    {{-- Money that came in at the desk is recorded where the money
                         is shown: it is this row's money, not a page of its own. --}}
                    @if ($money === null || ! $money->isSettled())
                        <details class="manual-payment">
                            <summary class="academy-table-action">{{ __('admin.payments.record') }}</summary>
                            <form method="POST"
                                  action="{{ route('admin.students.recordPayment', [$student_id, $course->id]) }}">
                                @csrf
                                <p class="manual-payment__intro">{{ __('admin.payments.record_intro') }}</p>

                                <label class="form-label" for="amount-{{ $course->id }}">{{ __('admin.payments.amount') }}</label>
                                <input class="form-control form-control-sm" id="amount-{{ $course->id }}"
                                       name="amount" type="number" min="1" step="1" required
                                       value="{{ \App\Support\CourseFee::full($course) / 100 }}">

                                <label class="form-label" for="method-{{ $course->id }}">{{ __('admin.payments.method') }}</label>
                                <select class="form-select form-select-sm" id="method-{{ $course->id }}"
                                        name="method" required>
                                    @foreach (array_keys(\App\Models\Payment::METHODS) as $method)
                                        <option value="{{ $method }}">{{ __('admin.payments.methods.'.$method) }}</option>
                                    @endforeach
                                </select>

                                <label class="form-label" for="received-{{ $course->id }}">{{ __('admin.payments.received_on') }}</label>
                                <input class="form-control form-control-sm" id="received-{{ $course->id }}"
                                       name="received_on" type="date" required value="{{ now()->toDateString() }}">

                                <label class="form-label" for="reference-{{ $course->id }}">{{ __('admin.payments.reference') }}</label>
                                <input class="form-control form-control-sm" id="reference-{{ $course->id }}"
                                       name="reference" type="text" maxlength="191">

                                <button type="submit" class="btn btn-sm btn-primary mt-2">{{ __('admin.payments.save') }}</button>
                            </form>
                        </details>
                    @endif
                </td>
                <td data-label="{{ __('common.actions') }}" class="actions-cell text-end">
                    <div class="action-group">
                        @if ($course->pivot->status === 'approve')
                            @if (isset($winbacks[$course->id]))
                                <span class="text-muted small">{{ __('admin.winback.already_sent_on', ['date' => \Illuminate\Support\Carbon::parse($winbacks[$course->id])->translatedFormat('d M Y')]) }}</span>
                            @else
                                {{-- What the email says, before it is sent: the words
                                     are the same ones the notification prints. --}}
                                <details class="winback-preview">
                                    <summary class="btn btn-sm btn-outline-secondary">{{ __('admin.winback.preview') }}</summary>
                                    <div class="text-start small p-2 border rounded mt-1">
                                        <strong>{{ __('emails.subjects.course_went_quiet', ['course' => $course->name]) }}</strong>
                                        <p class="mb-1 mt-1">{{ __('notifications.course_went_quiet.mail_line', ['name' => $student_name ?? '', 'course' => $course->name]) }}</p>
                                        <p class="mb-0 text-muted">{{ __('notifications.course_went_quiet.mail_footer') }}</p>
                                        <form method="POST" action="{{ route('admin.students.winback', [$student_id, $course->id]) }}" class="mt-2">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('admin.winback.send') }}</button>
                                        </form>
                                    </div>
                                </details>
                            @endif
                        @endif

                        @if($course->pivot->status !== 'approve')
                            <form method="POST" action="{{route('admin.students.approveCourses',[$student_id,$course->id])}}">
                                @csrf
                                <button type="submit" class="academy-table-action">{{ __('admin.requests.approve') }}</button>
                            </form>
                        @endif
                        @if($course->pivot->status !== 'reject')
                            {{-- the box asks why before this posts (js/reject-reason.js) --}}
                            <form method="POST" action="{{route('admin.students.rejectCourses',[$student_id,$course->id])}}"
                                  data-reject-summary="{{ $course->name }}">
                                @csrf
                                <input type="hidden" name="rejection_reason" value="" data-reject-reason>
                                <input type="hidden" name="rejection_reason_other" value="" data-reject-reason-other>
                                <button type="submit" class="academy-table-action academy-table-action--danger" data-reject-open>{{ __('admin.requests.reject') }}</button>
                            </form>
                        @endif
                        {{-- the row goes and the removal is recorded below --}}
                        <form method="POST" action="{{route('admin.students.removeCourse',[$student_id,$course->id])}}"
                              onsubmit="return confirm('{{ __('admin.students.remove_confirm') }}');">
                            @csrf
                            <button type="submit" class="academy-table-action academy-table-action--danger">{{ __('common.extra.remove') }}</button>
                        </form>

                        {{-- The two things the academy can decide by hand when a
                             link is the problem: send a fresh one, or allow one
                             more expiry past the cap. Both are written to the
                             activity log, and neither changes what the site did. --}}
                        @if ($money && ! $money->isSettled())
                            <form method="POST" action="{{ route('admin.students.issueLink', [$student_id, $course->id]) }}"
                                  class="d-inline">
                                @csrf
                                <button type="submit" class="academy-table-action">{{ __('admin.students.issue_link') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.students.grantExpiry', [$student_id, $course->id]) }}"
                                  class="d-inline">
                                @csrf
                                <button type="submit" class="academy-table-action">{{ __('admin.students.grant_expiry') }}</button>
                            </form>
                        @endif

                        {{-- Money that was taken is given back here, and recording
                             it is what lets the reject and remove buttons above
                             work at all. It sits with them so the sentence that
                             holds a decision can name a control on the same row. --}}
                        @php($refund = $money ? ($refunds[$money->id] ?? null) : null)

                        @if ($refund)
                            <a class="academy-table-action" href="{{ route('admin.refunds.document', $refund->id) }}">
                                {{ __('payments.refunds.document_link', ['number' => $refund->number]) }}
                            </a>
                        @elseif ($money && $money->isPaid())
                            <details class="refund-control">
                                <summary class="academy-table-action">{{ __('payments.refunds.button') }}</summary>
                                <form method="POST" action="{{ route('admin.students.refundCourse', [$student_id, $course->id]) }}"
                                      class="refund-form">
                                    @csrf
                                    <p class="form-hint">{{ __('payments.refunds.form_intro') }}</p>

                                    <label class="form-label" for="refund-amount-{{ $course->id }}">{{ __('payments.refunds.amount') }}</label>
                                    <input class="form-control form-control-sm" id="refund-amount-{{ $course->id }}" name="amount"
                                           type="number" min="1" step="1" required
                                           value="{{ (int) ($money->amount / 100) }}">

                                    <label class="form-label" for="refund-method-{{ $course->id }}">{{ __('payments.refunds.method') }}</label>
                                    <select class="form-select form-select-sm" id="refund-method-{{ $course->id }}" name="method" required>
                                        @foreach (\App\Models\PaymentRefund::METHODS as $method)
                                            <option value="{{ $method }}">{{ __('payments.refunds.methods.'.$method) }}</option>
                                        @endforeach
                                    </select>

                                    <label class="form-label" for="refund-reference-{{ $course->id }}">{{ __('payments.refunds.reference') }}</label>
                                    <input class="form-control form-control-sm" id="refund-reference-{{ $course->id }}" name="reference"
                                           type="text" maxlength="191" value="{{ old('reference') }}">

                                    <label class="form-label" for="refund-note-{{ $course->id }}">{{ __('payments.refunds.note') }}</label>
                                    <textarea class="form-control form-control-sm" id="refund-note-{{ $course->id }}" name="note" rows="2" maxlength="2000">{{ old('note') }}</textarea>

                                    <button type="submit" class="academy-table-action academy-table-action--danger">{{ __('payments.refunds.submit') }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </td>


            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    </div>

    @if($removals->isNotEmpty())
        <h6 class="mt-4">{{ __('admin.empty.removed_heading') }}</h6>
        <p class="page-sub">{{ __('admin.empty.removed_note') }}</p>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                <tr>
                    <th scope="col">{{ __('admin.empty.th_course') }}</th>
                    <th scope="col">{{ __('admin.empty.th_status_removed') }}</th>
                    <th scope="col">{{ __('admin.empty.th_removed_by') }}</th>
                    <th scope="col">{{ __('admin.empty.th_removed_on') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($removals as $removal)
                    <tr>
                        <td>{{ $removal->course_name }}</td>
                        <td>
                            <span class="academy-status academy-status--{{ $removal->status_at_removal }}">{{ $statusLabels[$removal->status_at_removal] ?? ucfirst($removal->status_at_removal) }}</span>
                        </td>
                        <td>{{ \App\Support\EmptyValue::of($removal->removed_by_name) }}</td>
                        <td>{{ \App\Support\EmptyValue::of($removal->removed_at ? $removal->removed_at->translatedFormat('d M Y, H:i') : null) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @include('admin.inc.reject-reason-modal')
@endsection
