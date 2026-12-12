/*
 * Forms that answer without reloading the page.
 * Path: public/front/js/form-ajax.js
 *
 * The contact form, the newsletter box in the footer, the enrol form on a
 * course page and the cancel button on My Enrollments were all ordinary posts:
 * the whole page came back, and on the three that worked nothing on screen said
 * so. That is the same reload the search no longer does, so these forms are sent
 * the same way, and the answer is shown where the form is.
 *
 * A form marked [data-ajax-form] names its notice with data-ajax-notice, so the
 * answer appears in that live region: the message the server sent back, or the
 * field errors when the server refused it. data-ajax-reset clears the form after
 * it worked, and data-ajax-remove names the element to take away (the row a
 * cancelled request sat in).
 *
 * The forms keep their method and action, so with JavaScript off the same
 * buttons still post and the page still comes back the old way.
 */
(function () {
    'use strict';

    function noticeOf(form) {
        var id = form.getAttribute('data-ajax-notice');

        return id ? document.getElementById(id) : null;
    }

    function say(form, message, ok) {
        var notice = noticeOf(form);

        if (!notice) {
            return;
        }

        notice.textContent = message || '';
        notice.className = notice.className.replace(/\s*(text-success|text-danger)/g, '')
            + (ok ? ' text-success' : ' text-danger');
    }

    // the field errors when the server refused the post, otherwise the message
    // it sent back, otherwise the one the form carries for a failed request
    function reason(data, form) {
        if (data && data.errors) {
            var lines = [];

            Object.keys(data.errors).forEach(function (key) {
                (data.errors[key] || []).forEach(function (line) {
                    lines.push(line);
                });
            });

            if (lines.length) {
                return lines.join(' ');
            }
        }

        if (data && data.message) {
            return data.message;
        }

        return form.getAttribute('data-msg-failed') || '';
    }

    function busy(form, on) {
        var button = form.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = on;
        }

        form.classList.toggle('is-busy', on);
    }

    function takeAway(form) {
        var selector = form.getAttribute('data-ajax-remove');

        if (!selector) {
            return;
        }

        // found before the row goes: once it is gone the form inside it has no
        // table above it any more
        var table = form.closest('table');
        var element = form.closest(selector);

        if (element && element.parentNode) {
            element.parentNode.removeChild(element);
        }

        // the table on My Enrollments has a quiet line for the day the last
        // request goes
        var empty = document.getElementById('enrollments-empty');

        if (table && empty && !table.querySelector('tbody tr')) {
            table.hidden = true;
            empty.hidden = false;
        }
    }

    function handle(form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch) {
                return;
            }

            // a confirm() in the page has already had its say
            if (event.defaultPrevented) {
                return;
            }

            event.preventDefault();
            busy(form, true);

            window.fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                return response.json().then(function (data) {
                    return {ok: response.ok && !!data && data.ok !== false, data: data};
                }).catch(function () {
                    return {ok: false, data: {message: form.getAttribute('data-msg-failed') || ''}};
                });
            }).then(function (result) {
                busy(form, false);

                if (!result.ok) {
                    say(form, reason(result.data, form), false);

                    return;
                }

                say(form, reason(result.data, form), true);

                if (form.hasAttribute('data-ajax-reset')) {
                    form.reset();
                }

                takeAway(form);
            }).catch(function () {
                busy(form, false);
                say(form, form.getAttribute('data-msg-failed') || '', false);
            });
        });
    }

    function start() {
        Array.prototype.slice.call(document.querySelectorAll('[data-ajax-form]')).forEach(handle);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
