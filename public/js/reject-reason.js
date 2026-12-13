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

    var instance = null;
    var form = null;
    var trigger = null;

    function previewText() {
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

        summary.textContent = form.getAttribute('data-reject-summary') || '';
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

        var isOther = choice.value === 'other';
        var reason = form.querySelector('[data-reject-reason]');
        var note = form.querySelector('[data-reject-reason-other]');
        var target = form;

        if (reason) {
            reason.value = isOther ? 'other' : choice.value;
        }

        if (note) {
            note.value = isOther ? other.value.trim() : '';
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
