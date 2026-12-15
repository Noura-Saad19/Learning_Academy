{{--
    The box the Reject button opens: the reasons the academy refuses a request
    for, and room to write one of its own. The answer is stored on the
    enrolment, and the student reads it on their page and in the mail that
    tells them the decision.

    It is one box for the whole page. The button that opens it carries the
    reject form it belongs to, so a page listing fifty requests does not carry
    fifty copies of this markup.
--}}
@php
    // One box, two questions: the request queue asks why a request is refused,
    // the coupon list asks why a coupon is. A page that wants its own words
    // passes them in; the rest read as the request queue always has.
    $boxTitle = $boxTitle ?? __('rejection.title');
    $boxSubtitle = $boxSubtitle ?? __('rejection.subtitle');
    $boxConfirm = $boxConfirm ?? __('rejection.confirm');
    $boxCancel = $boxCancel ?? __('rejection.keep_waiting');
    $boxPreview = $boxPreview ?? __('rejection.student_sees');
@endphp
<div class="modal fade" id="reject-reason-modal" tabindex="-1" aria-labelledby="reject-reason-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="reject-reason-title">{{ $boxTitle }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('rejection.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="page-sub" data-reject-summary></p>
                <p class="page-sub">{{ $boxSubtitle }}</p>

                <div class="mb-3" data-reject-choice-wrap>
                    <label class="form-label" for="reject-reason-choice">{{ __('rejection.label') }}</label>
                    {{-- Nothing is chosen to begin with: a reason that was already
                         there would satisfy the requirement without anyone
                         deciding it, which is no reason at all. --}}
                    <select class="form-select" id="reject-reason-choice" data-reject-choice>
                        <option value="">{{ __('rejection.choose') }}</option>
                        @foreach(\App\Models\RejectionReason::options() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                        <option value="{{ \App\Models\RejectionReason::OTHER }}">{{ __('rejection.other') }}</option>
                    </select>
                </div>

                <div class="mb-3" data-reject-other-wrap hidden>
                    <label class="form-label" for="reject-reason-other" data-reject-other-label>{{ __('rejection.other_label') }}</label>
                    <textarea class="form-control" id="reject-reason-other" rows="3"
                              maxlength="{{ \App\Models\RejectionReason::MAX_LENGTH }}"
                              placeholder="{{ __('rejection.other_placeholder') }}" data-reject-other></textarea>
                </div>

                {{-- The sentence as the student will read it, before it is sent. --}}
                <p class="small text-muted mb-0" data-reject-preview-wrap hidden>{{ $boxPreview }}:
                    <span data-reject-preview></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $boxCancel }}</button>
                {{-- Stays disabled until a reason is picked, so the requirement is
                     not just a decoration on the form. --}}
                <button type="button" class="btn btn-danger" data-reject-confirm disabled>{{ $boxConfirm }}</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/reject-reason.js') }}" defer></script>
@endpush
