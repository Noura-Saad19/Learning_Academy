@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['course_id']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.add_course_title') }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.students.storeCourse',$student_id)}}"
          data-assign-course-form data-course-statuses="{{ $existing->toJson() }}">
        @csrf
        {{-- Set by the box that asks before a rejection is reversed. Anything
             else, including a browser without the script, leaves it at 0 and
             the server refuses to reverse a rejection without it. --}}
        <input type="hidden" name="confirm_approve" value="0" data-confirm-approve>

        <div class="form-main">
            <p class="form-note">{{ __('common.all_fields_required') }}</p>

            <div class="mb-3">
                <label class="form-label" for="course_id">{{ __('admin.students.course') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <select data-searchable data-search-url="{{ route('admin.search.courses') }}" name="course_id" id="course_id" class="form-select @error('course_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="course_id-error">
                    @foreach($courses as $course)
                        <option value="{{$course->id}}" @if((string) old('course_id') === (string) $course->id) selected @endif>{{$course->name}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="course_id-error">@error('course_id'){{ implode(' ', $errors->get('course_id')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.students.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.students.showCourses',$student_id)}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>

    {{-- The student was rejected from this course before. Assigning it would
         reverse that, which is the admin's own earlier decision, so it is asked
         first rather than done in passing. --}}
    <div class="modal fade" id="course-rejected-confirm" tabindex="-1"
         aria-labelledby="course-rejected-confirm-title" aria-hidden="true" data-course-rejected-modal>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="course-rejected-confirm-title">{{ __('admin.students.rejected_confirm_title') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.cancel') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">{{ __('admin.students.rejected_confirm_body') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="button" class="btn btn-primary" data-course-rejected-approve>{{ __('admin.students.rejected_confirm_approve') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var form = document.querySelector('[data-assign-course-form]');

            if (! form) {
                return;
            }

            var statuses = {};

            try {
                statuses = JSON.parse(form.getAttribute('data-course-statuses') || '{}');
            } catch (error) {
                statuses = {};
            }

            var select = form.querySelector('select[name="course_id"]');
            var confirmField = form.querySelector('[data-confirm-approve]');
            var modalElement = document.querySelector('[data-course-rejected-modal]');
            var approveButton = document.querySelector('[data-course-rejected-approve]');

            if (! select || ! confirmField || ! modalElement || ! approveButton) {
                return;
            }

            // The bootstrap bundle is loaded at the foot of the page, after this
            // script, so the box is built when it is first needed rather than
            // here. Without it the form still posts and the server asks for the
            // confirmation in words instead of a box.
            function box() {
                if (! window.bootstrap) {
                    return null;
                }

                return window.bootstrap.Modal.getOrCreateInstance(modalElement);
            }

            form.addEventListener('submit', function (event) {
                // Only a rejection is asked about: an approved course says so in
                // words, and a request still waiting is answered in the queue.
                if (statuses[select.value] !== 'reject' || confirmField.value === '1') {
                    return;
                }

                var modal = box();

                if (! modal) {
                    return;
                }

                event.preventDefault();
                modal.show();
            });

            approveButton.addEventListener('click', function () {
                confirmField.value = '1';

                var modal = box();

                if (modal) {
                    modal.hide();
                }

                form.submit();
            });
        })();
    </script>
@endsection
