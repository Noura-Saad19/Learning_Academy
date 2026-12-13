/*
 * Ask before a request is cancelled, in the page instead of in the browser's
 * own confirm() box.
 * Path: public/front/js/confirm-cancel.js
 *
 * The button still sits in the ordinary POST form it always did: with this
 * script absent the form posts as before, and with it there the question is a
 * Bootstrap modal drawn in the site's own styles.
 *
 * The form is caught on the document in the capture phase, before the
 * no-reload handler (form-ajax.js) sees it, so the request is only sent once
 * the question has been answered. Confirming sets a mark and submits the form
 * again, and that second time this script steps out of the way.
 *
 * Bootstrap's modal owns Esc, the backdrop, the focus trap and giving focus
 * back to the button that opened it, so none of that is repeated here.
 */
(function () {
    'use strict';

    var MODAL = 'cancel-request-modal';
    var pending = null;

    function box() {
        return document.getElementById(MODAL);
    }

    function showModal(element) {
        if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(element).modal('show');

            return;
        }

        // no Bootstrap to drive it: the question is still asked
        element.classList.add('show');
        element.style.display = 'block';
        element.removeAttribute('aria-hidden');
    }

    function hideModal(element) {
        if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(element).modal('hide');

            return;
        }

        element.classList.remove('show');
        element.style.display = 'none';
        element.setAttribute('aria-hidden', 'true');
    }

    function send(form) {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();

            return;
        }

        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }

    function ask(form) {
        var element = box();

        // nothing to ask with: the request goes, as it does without JavaScript
        if (!element) {
            form.dataset.confirmed = '1';
            send(form);

            return;
        }

        pending = form;

        var course = element.querySelector('[data-cancel-course]');
        if (course) {
            course.textContent = form.getAttribute('data-course') || '';
        }

        showModal(element);
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form || !form.getAttribute || !form.hasAttribute('data-confirm-cancel')) {
            return;
        }

        // answered: let the no-reload handler have it
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;

            return;
        }

        event.preventDefault();
        event.stopPropagation();
        ask(form);
    }, true);

    document.addEventListener('click', function (event) {
        var confirm = event.target.closest ? event.target.closest('[data-cancel-confirm]') : null;

        if (!confirm || !pending) {
            return;
        }

        var form = pending;
        var element = box();
        pending = null;

        if (element) {
            hideModal(element);
        }

        form.dataset.confirmed = '1';
        send(form);
    });
})();
