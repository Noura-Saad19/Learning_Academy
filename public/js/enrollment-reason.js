/**
 * The "Why?" button beside a refused request opens the reason the academy
 * gave for it.
 *
 * Bootstrap's own modal handles Escape, the backdrop, the scroll lock and the
 * focus trap; this only fills the box from the button and puts the focus back
 * on the button when the box closes, so a keyboard does not start over at the
 * top of the page.
 */
(function () {
    var modalElement = document.getElementById('enrollment-reason-modal');
    var $ = window.jQuery;

    if (!modalElement || !$) {
        return;
    }

    var trigger = null;

    function fill(name, value) {
        var target = modalElement.querySelector('[data-reason-' + name + ']');

        if (target) {
            target.textContent = value || '';
        }
    }

    function open(button) {
        var date = button.getAttribute('data-reason-date') || '';
        var dateRow = modalElement.querySelector('[data-reason-date-row]');

        trigger = button;

        fill('course', button.getAttribute('data-reason-course'));
        fill('text', button.getAttribute('data-reason-text'));
        fill('date', date);

        // A request the admin added by hand has no decision date to show, so
        // the line goes rather than printing a dash under it.
        if (dateRow) {
            dateRow.hidden = date === '';
        }

        $(modalElement).modal('show');
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-reason-open]') : null;

        if (!button) {
            return;
        }

        event.preventDefault();
        open(button);
    });

    $(modalElement).on('hidden.bs.modal', function () {
        if (trigger && trigger.focus) {
            trigger.focus();
            trigger = null;
        }
    });
})();
