/*
 * Course search that does not reload the page.
 * Path: public/front/js/search-ajax.js
 *
 * The search form on a category page was an ordinary form: the whole page came
 * back, the browser jumped to the top, and the box you had just typed in lost
 * its place. This sends the same request with fetch and swaps in only the
 * results, which is how the search works in skills_hub.
 *
 * One deliberate search is one request: Enter in the box and the Search button
 * both submit the form, and nothing at all happens while you type. The address
 * bar keeps up, so a result can be shared or reloaded. The request still on its
 * way is dropped when a newer one starts, so a slow answer for an old query
 * cannot land on top of a newer one, and only the newest request ends the wait.
 *
 * Choosing another category is not a filter on this page: it is a different
 * category page, with its own breadcrumb and its own URL, so that choice goes
 * through as an ordinary visit to the new page instead of swapping a block of
 * the old one.
 *
 * A search that does not go through says so. The notice is a polite live
 * region, so it is announced rather than only shown, and it is cleared as soon
 * as a search succeeds.
 *
 * Without fetch the form still submits the old way.
 */
(function () {
    'use strict';

    function busy(button, on) {
        if (!button) {
            return;
        }

        button.disabled = on;
        button.classList.toggle('is-loading', on);
    }

    function init(box) {
        var form = document.getElementById(box.getAttribute('data-search-form'));
        var input = document.getElementById(box.getAttribute('data-search-input'));
        var button = document.getElementById(box.getAttribute('data-search-button'));
        var notice = document.getElementById(box.getAttribute('data-search-notice'));
        var clear = document.getElementById(box.getAttribute('data-search-clear'));

        if (!form || !input || !window.fetch || !window.DOMParser) {
            return;
        }

        var action = form.getAttribute('action');
        var category = form.getAttribute('data-search-category');
        var controller = null;
        var seq = 0;        // numbers the requests, so only the newest ends the wait
        var pending = null; // the query on its way, if any

        // every field of the form, so a filter added later is carried without
        // touching this script
        function query() {
            var parts = [];

            Array.prototype.forEach.call(form.elements, function (field) {
                if (!field.name || field.disabled) {
                    return;
                }

                var value = (field.value || '').trim();

                if (value === '') {
                    return;
                }

                // the category the page already shows is not a filter, and a URL
                // that repeats it says nothing a reader can use
                if (field.name === 'category_id' && category !== null && String(value) === String(category)) {
                    return;
                }

                parts.push(encodeURIComponent(field.name) + '=' + encodeURIComponent(value));
            });

            return parts.join('&');
        }

        var shown = query(); // the query whose results are on screen

        function urlFor(qs) {
            return qs === '' ? action : action + '?' + qs;
        }

        function field(name) {
            return form.querySelector('[name="' + name + '"]');
        }

        function anotherCategory() {
            var select = field('category_id');

            return !!select && category !== null && select.value !== ''
                && String(select.value) !== String(category);
        }

        function filtersOn() {
            return query() !== '';
        }

        function syncClear() {
            if (clear) {
                clear.hidden = !filtersOn();
            }
        }

        function say(message) {
            if (notice) {
                notice.textContent = message || '';
            }
        }

        function failed() {
            say(notice ? notice.getAttribute('data-msg-failed') : '');
        }

        function load(qs) {
            if (qs === shown || qs === pending) {
                return;
            }

            // drop the request that is still on its way, so a slow answer for an
            // old query cannot land on top of a newer one
            if (controller) {
                controller.abort();
            }

            controller = window.AbortController ? new AbortController() : null;

            var mine = ++seq;
            pending = qs;
            say('');
            busy(button, true);

            var url = urlFor(qs);
            var options = {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            };

            if (controller) {
                options.signal = controller.signal;
            }

            window.fetch(url, options)
                .then(function (response) {
                    // a filter the server will not take comes back as a redirect,
                    // and the results on screen would then be unfiltered
                    if (response.redirected) {
                        throw new Error('the search was refused');
                    }

                    if (!response.ok) {
                        throw new Error('search failed with ' + response.status);
                    }

                    return response.text();
                })
                .then(function (html) {
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById(box.id);

                    // the page came back without the block that was asked for:
                    // the results on screen are stale, so say the search failed
                    if (!fresh) {
                        throw new Error('search response had no results');
                    }

                    box.innerHTML = fresh.innerHTML;
                    shown = qs;
                    say('');
                    syncClear();

                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', url);
                    }
                })
                .catch(function (error) {
                    // a superseded request is not a failure: the newer one speaks
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    if (mine === seq) {
                        failed();
                    }
                })
                .then(function () {
                    // an older request finishing late must not free the button
                    if (mine === seq) {
                        pending = null;
                        busy(button, false);
                    }
                });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var qs = query();

            if (anotherCategory()) {
                // a different category is a different page: visit it
                window.location.assign(urlFor(qs));

                return;
            }

            load(qs);
        });

        if (clear) {
            clear.addEventListener('click', function (event) {
                // a click that opens a new tab is not a search on this page
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.button > 0) {
                    return;
                }

                event.preventDefault();
                input.value = '';

                var trainer = field('trainer_id');
                var select = field('category_id');

                if (trainer) {
                    trainer.value = '';
                }

                // every other filter the form carries, so clearing really clears
                Array.prototype.forEach.call(form.elements, function (element) {
                    if (element.name && element.name !== 'q' && element.name !== 'category_id') {
                        element.value = '';
                    }
                });

                if (select && category !== null) {
                    select.value = category;
                }

                // the nice-select plugin draws its own box over the real select
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.niceSelect) {
                    window.jQuery('select').niceSelect('update');
                }

                load(query());
            });
        }

        syncClear();
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-search-ajax]'), init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
