/*
 * The bell opens the newest notifications in a panel.
 *
 * Without this script the bell is a link to the notifications page, so nothing
 * here is the only way to reach anything. With it, the bell opens a panel that
 * closes on Escape, on a click outside it, and when focus leaves it.
 */
(function () {
    'use strict';

    var OPEN = 'is-open';

    function panelOf(toggle) {
        var id = toggle.getAttribute('aria-controls');

        return id ? document.getElementById(id) : null;
    }

    function close(toggle, panel, returnFocus) {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove(OPEN);

        if (returnFocus) {
            toggle.focus();
        }
    }

    function open(toggle, panel) {
        // One panel at a time: the headers carry one, but a page can show two
        // signed-in areas while a session is being switched.
        document.querySelectorAll('[data-notification-toggle]').forEach(function (other) {
            var otherPanel = panelOf(other);

            if (otherPanel && otherPanel !== panel) {
                close(other, otherPanel, false);
            }
        });

        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        toggle.classList.add(OPEN);
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest ? event.target.closest('[data-notification-toggle]') : null;

        if (toggle) {
            var panel = panelOf(toggle);

            if (!panel) {
                return;
            }

            event.preventDefault();

            if (panel.hidden) {
                open(toggle, panel);
            } else {
                close(toggle, panel, false);
            }

            return;
        }

        // A click anywhere else closes the open panel, unless it landed inside
        // the panel itself (following a notice is the point of it).
        document.querySelectorAll('[data-notification-menu]').forEach(function (menu) {
            var openToggle = menu.querySelector('[data-notification-toggle][aria-expanded="true"]');
            var openPanel = menu.querySelector('[data-notification-panel]');

            if (!openToggle || !openPanel) {
                return;
            }

            if (!menu.contains(event.target)) {
                close(openToggle, openPanel, false);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll('[data-notification-toggle][aria-expanded="true"]').forEach(function (toggle) {
            var panel = panelOf(toggle);

            if (panel) {
                close(toggle, panel, true);
            }
        });
    });

    // Tabbing out of the panel closes it, so the next Tab does not walk through
    // a menu that is no longer being looked at.
    document.addEventListener('focusin', function (event) {
        document.querySelectorAll('[data-notification-menu]').forEach(function (menu) {
            var toggle = menu.querySelector('[data-notification-toggle][aria-expanded="true"]');
            var panel = menu.querySelector('[data-notification-panel]');

            if (toggle && panel && !panel.hidden && !menu.contains(event.target)) {
                close(toggle, panel, false);
            }
        });
    });
})();
