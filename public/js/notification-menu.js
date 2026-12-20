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

/*
 * The bell keeps itself current.
 *
 * Two layers, one behaviour: a notice that arrives while somebody is looking at
 * the site appears without a page reload.
 *
 * 1. The timer, which needs nothing configured. Every 30 seconds - slow enough
 *    that a laptop running the site is not hammered, quick enough that a bell
 *    does not feel dead - the panel asks its own feed for the newest notices and
 *    swaps them in. It stops while the tab is hidden, catches up the moment it is
 *    shown again, and never closes a panel somebody has open: an admin reading a
 *    notice should not lose it because a new one arrived.
 *
 * 2. Push, when the academy has configured it. The four values arrive as data
 *    attributes on the panel; without them nothing is loaded and nothing is
 *    logged, and the timer is the whole feature.
 */
(function () {
    'use strict';

    if (!window.fetch || !window.AbortController) return;

    function badge(menu, unread) {
        var toggle = menu.querySelector('[data-notification-toggle]');
        if (!toggle) return;

        var count = toggle.querySelector('.notification-bell__count');

        if (unread > 0) {
            if (!count) {
                count = document.createElement('span');
                count.className = 'notification-bell__count';
                count.setAttribute('aria-hidden', 'true');
                toggle.appendChild(count);
            }

            count.textContent = String(unread);
        } else if (count) {
            count.remove();
        }
    }

    function enhance(panel) {
        var feed = panel.getAttribute('data-notification-feed');
        if (!feed) return;

        var menu = panel.closest('[data-notification-menu]');
        var body = panel.querySelector('[data-notification-body]');
        var toggle = menu ? menu.querySelector('[data-notification-toggle]') : null;
        var interval = parseInt(panel.getAttribute('data-notification-interval'), 10) || 30000;

        // Clearing everything happens here, in the panel, without leaving the
        // page: the form posts itself if this fails, so the action never depends
        // on the script being there.
        var readAll = panel.querySelector('[data-notification-read-all]');

        if (readAll) {
            readAll.addEventListener('submit', function (event) {
                event.preventDefault();

                fetch(readAll.getAttribute('action'), {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    body: new FormData(readAll),
                }).then(function (response) {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    refresh();
                }).catch(function () {
                    readAll.submit();
                });
            });
        }

        var timer = null;
        var controller = null;
        var busy = false;

        function apply(payload) {
            if (!body || typeof payload.html !== 'string') return;

            // The panel stays open and keeps its place: a notice arriving is not
            // a reason to close what somebody is reading.
            var scrolled = body.scrollTop;
            body.innerHTML = payload.html;
            body.scrollTop = scrolled;

            badge(menu, payload.unread || 0);

            if (toggle) {
                var label = payload.unread > 0
                    ? (toggle.getAttribute('data-label-count') || '').replace(':count', payload.unread)
                    : (toggle.getAttribute('data-label-none') || '');

                if (label) {
                    toggle.setAttribute('aria-label', label);
                    toggle.setAttribute('title', label);
                }
            }
        }

        function refresh() {
            if (busy || document.hidden) return;
            busy = true;

            controller = new AbortController();

            fetch(feed, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(apply).catch(function (error) {
                // A quiet bell is not worth a console full of noise: the next
                // tick tries again.
                if (error && error.name === 'AbortError') return;
            }).then(function () {
                busy = false;
            });
        }

        function start() {
            if (timer === null) {
                timer = window.setInterval(refresh, interval);
            }
        }

        function stop() {
            window.clearInterval(timer);
            timer = null;
            if (controller) controller.abort();
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stop();
                return;
            }

            // Back in view: catch up at once, then carry on waiting.
            refresh();
            start();
        });

        start();

        // Push, if it is configured. Loading the client only when there is a key
        // keeps a site without push from fetching a script it will not use.
        var key = panel.getAttribute('data-notification-push-key');
        var cluster = panel.getAttribute('data-notification-push-cluster');
        var channel = panel.getAttribute('data-notification-push-channel');
        var auth = panel.getAttribute('data-notification-push-auth');
        var token = panel.getAttribute('data-notification-push-token');

        if (!key || !cluster || !channel || !auth || window.Pusher) {
            if (window.Pusher && channel && auth) {
                subscribe(window.Pusher, key, cluster, channel, auth, token, refresh);
            }
            return;
        }

        // The same library from the CDN the security policy already allows, so
        // turning push on does not mean widening script-src for it.
        var script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/pusher-js@8.2.0/dist/web/pusher.min.js';
        script.async = true;
        script.onload = function () {
            subscribe(window.Pusher, key, cluster, channel, auth, token, refresh);
        };
        document.head.appendChild(script);
    }

    function subscribe(Pusher, key, cluster, channel, auth, token, refresh) {
        if (typeof Pusher !== 'function') return;

        try {
            var client = new Pusher(key, {
                cluster: cluster,
                forceTLS: true,
                // The channel is private, so Pusher asks this app who may listen
                // to it, and the answer has to come back signed. The address is
                // the one the page was given: absolute, because this app is served
                // under a path on the demo host and a root-relative one would ask
                // the wrong host for it.
                authEndpoint: auth,
                auth: {headers: {'X-CSRF-TOKEN': token || ''}}
            });
            client.subscribe(channel).bind('notification.arrived', refresh);
        } catch (error) {
            // The timer is still running, so a push that cannot connect costs
            // the reader nothing.
        }
    }

    function start() {
        document.querySelectorAll('[data-notification-panel][data-notification-feed]').forEach(enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
