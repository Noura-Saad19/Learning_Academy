/**
 * The Reject button asks why before it posts.
 *
 * The form works on its own when JavaScript is off: the reason travels in two
 * hidden fields that stay empty, so the request is rejected with no reason
 * recorded rather than with a guess. With JavaScript on, the button opens the
 * shared box, the answer is copied into those fields, and the form is posted
 * from here. The box is the confirmation, so the form is submitted directly
 * and its own confirm() does not ask a second time.
 */
(function () {
    var modalElement = document.getElementById('reject-reason-modal');

    if (!modalElement || !window.bootstrap) {
        return;
    }

    var choice = modalElement.querySelector('[data-reject-choice]');
    var other = modalElement.querySelector('[data-reject-other]');
    var otherWrap = modalElement.querySelector('[data-reject-other-wrap]');
    var summary = modalElement.querySelector('[data-reject-summary]');
    var preview = modalElement.querySelector('[data-reject-preview]');
    var confirm = modalElement.querySelector('[data-reject-confirm]');
    var choiceWrap = modalElement.querySelector('[data-reject-choice-wrap]');
    var otherLabel = modalElement.querySelector('[data-reject-other-label]');

    var instance = null;
    var form = null;
    var trigger = null;

    // A form that carries one free sentence instead of a list - refusing a
    // coupon, which asks for a reason in the academy's own words - opens the
    // same box with only that sentence in it.
    var noteOnly = false;

    function previewText() {
        if (noteOnly) {
            return other.value.trim();
        }

        if (choice.value === '') {
            return '';
        }

        if (choice.value === 'other') {
            return other.value.trim();
        }

        var chosen = choice.options[choice.selectedIndex];

        return chosen ? chosen.text : '';
    }

    function toggleOther() {
        if (noteOnly) {
            otherWrap.hidden = false;
            syncConfirm();

            return;
        }

        var isOther = choice.value === 'other';

        otherWrap.hidden = !isOther;
        syncConfirm();

        if (isOther) {
            other.focus();
        }
    }

    // A rejection has to say why, so the button stays shut until it does:
    // a reason from the list, or a sentence written under "another reason".
    function syncConfirm() {
        var text = previewText();
        var wrap = preview.parentNode;

        preview.textContent = text;

        if (wrap) {
            wrap.hidden = text === '';
        }

        confirm.disabled = text === '';
    }

    function open(button) {
        form = button.form;
        trigger = button;
        noteOnly = form.hasAttribute('data-reject-note-only');

        summary.textContent = form.getAttribute('data-reject-summary') || '';

        // With the box in charge, the row's own field is out of the way: it is
        // the field a page without JavaScript still needs.
        var inline = form.querySelector('[data-reject-inline]');

        if (inline) {
            inline.hidden = noteOnly;
        }

        if (choiceWrap) {
            choiceWrap.hidden = noteOnly;
        }

        if (otherLabel) {
            if (!otherLabel.hasAttribute('data-default-label')) {
                otherLabel.setAttribute('data-default-label', otherLabel.textContent);
            }

            var noteLabel = form.getAttribute('data-reject-note-label');

            otherLabel.textContent = noteOnly && noteLabel
                ? noteLabel
                : otherLabel.getAttribute('data-default-label');
        }

        // The sentence is read by whoever the page is about: a student on the
        // request queue, a trainer on the coupon list.
        if (!other.hasAttribute('data-default-placeholder')) {
            other.setAttribute('data-default-placeholder', other.getAttribute('placeholder') || '');
        }

        var notePlaceholder = form.getAttribute('data-reject-note-placeholder');

        other.setAttribute('placeholder', noteOnly && notePlaceholder
            ? notePlaceholder
            : other.getAttribute('data-default-placeholder'));

        // A coupon's reason may be longer than a request's, and the field
        // follows the form that opened the box rather than the box's own limit.
        if (!other.hasAttribute('data-default-maxlength')) {
            other.setAttribute('data-default-maxlength', other.getAttribute('maxlength') || '');
        }

        var noteMaxlength = form.getAttribute('data-reject-note-maxlength');

        other.setAttribute('maxlength', noteOnly && noteMaxlength
            ? noteMaxlength
            : other.getAttribute('data-default-maxlength'));

        choice.value = '';
        other.value = '';
        toggleOther();

        if (!instance) {
            instance = new bootstrap.Modal(modalElement);
        }

        instance.show();
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-reject-open]') : null;

        if (!button) {
            return;
        }

        event.preventDefault();
        open(button);
    });

    choice.addEventListener('change', toggleOther);
    other.addEventListener('input', syncConfirm);

    confirm.addEventListener('click', function () {
        if (!form || confirm.disabled) {
            return;
        }

        var isOther = !noteOnly && choice.value === 'other';
        var reason = form.querySelector('[data-reject-reason]');
        var note = form.querySelector('[data-reject-reason-other]');
        var inline = form.querySelector('[data-reject-inline]');
        var target = form;

        if (noteOnly) {
            // The row's own field is the one the server reads.
            if (inline) {
                inline.value = other.value.trim();
            }
        } else {
            if (reason) {
                reason.value = isOther ? 'other' : choice.value;
            }

            if (note) {
                note.value = isOther ? other.value.trim() : '';
            }
        }

        form = null;
        instance.hide();
        target.submit();
    });

    // Escape, the backdrop and the cancel button all land here: the focus goes
    // back to the button that opened the box, so the keyboard does not start
    // over at the top of the page.
    modalElement.addEventListener('hidden.bs.modal', function () {
        form = null;

        if (trigger && trigger.focus) {
            trigger.focus();
            trigger = null;
        }
    });
})();
