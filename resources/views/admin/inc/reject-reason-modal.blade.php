{{--
    The box the Reject button opens: the reasons the academy refuses a request
    for, and room to write one of its own. The answer is stored on the
    enrolment, and the student reads it on their page and in the mail that
    tells them the decision.

    It is one box for the whole page. The button that opens it carries the
    reject form it belongs to, so a page listing fifty requests does not carry
    fifty copies of this markup.
--}}
<div class="modal fade" id="reject-reason-modal" tabindex="-1" aria-labelledby="reject-reason-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="reject-reason-title">{{ __('rejection.title') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('rejection.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="page-sub" data-reject-summary></p>
                <p class="page-sub">{{ __('rejection.subtitle') }}</p>

                <div class="mb-3">
                    <label class="form-label" for="reject-reason-choice">{{ __('rejection.label') }}</label>
                    {{-- Nothing is chosen to begin with: a reason that was already
                         there would satisfy the requirement without anyone
                         deciding it, which is no reason at all. --}}
                    <select class="form-select" id="reject-reason-choice" data-reject-choice>
                        <option value="">{{ __('rejection.choose') }}</option>
                        @foreach(\App\Support\RejectionReason::options() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                        <option value="{{ \App\Support\RejectionReason::OTHER }}">{{ __('rejection.other') }}</option>
                    </select>
                </div>

                <div class="mb-3" data-reject-other-wrap hidden>
                    <label class="form-label" for="reject-reason-other">{{ __('rejection.other_label') }}</label>
                    <textarea class="form-control" id="reject-reason-other" rows="3"
                              maxlength="{{ \App\Support\RejectionReason::MAX_LENGTH }}"
                              placeholder="{{ __('rejection.other_placeholder') }}" data-reject-other></textarea>
                </div>

                {{-- The sentence as the student will read it, before it is sent. --}}
                <p class="small text-muted mb-0" data-reject-preview-wrap hidden>{{ __('rejection.student_sees') }}:
                    <span data-reject-preview></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('rejection.keep_waiting') }}</button>
                {{-- Stays disabled until a reason is picked, so the requirement is
                     not just a decoration on the form. --}}
                <button type="button" class="btn btn-danger" data-reject-confirm disabled>{{ __('rejection.confirm') }}</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/reject-reason.js') }}" defer></script>
@endpush
