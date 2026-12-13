/**
 * The Reject button in the trainer queue refuses to post without a reason.
 *
 * The workspace has no framework behind it, so this is the whole of it: a
 * rejection needs a reason picked from the list, or a sentence written under
 * "another reason". The button opens the folded reason fields and says what is
 * missing instead of posting. Without JavaScript the server refuses the same
 * rejection and says the same thing, so nothing is recorded either way.
 */
(function () {
    var forms = document.querySelectorAll('.decision-actions');

    Array.prototype.forEach.call(forms, function (form) {
        var reject = form.querySelector('button[name="decision"][value="reject"]');
        var choice = form.querySelector('select[name="rejection_reason"]');
        var note = form.querySelector('input[name="rejection_reason_other"]');
        var picker = form.querySelector('.reason-picker');
        var error = form.querySelector('[data-reason-error]');

        if (!reject || !choice) {
            return;
        }

        function missing() {
            if (choice.value === '') {
                return true;
            }

            return choice.value === 'other' && note !== null && note.value.trim() === '';
        }

        function clear() {
            if (error) {
                error.hidden = true;
            }
        }

        reject.addEventListener('click', function (event) {
            if (!missing()) {
                clear();

                return;
            }

            event.preventDefault();

            if (picker) {
                picker.open = true;
            }

            if (error) {
                error.hidden = false;
            }

            choice.focus();
        });

        [choice, note].forEach(function (field) {
            if (!field) {
                return;
            }

            field.addEventListener('change', clear);
            field.addEventListener('input', clear);
        });
    });
})();
