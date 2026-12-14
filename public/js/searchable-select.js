/* A long select gets a search box in front of it, without a library.
 *
 * The select stays in the form and stays the field that is submitted. What is
 * added is a text box and a list: the box filters, the list is the answer, and
 * choosing a row writes the select's value and fires its change event, so any
 * page script that watches the select keeps working.
 *
 * Nothing here runs unless the select carries data-searchable, and nothing is
 * hidden until this script runs: with JavaScript off, or with the request to
 * the endpoint failing, the plain select is what the person uses.
 */
(function () {
    'use strict';

    if (!window.fetch || !window.AbortController) return;

    var words = document.body.dataset;
    var loading = words.selectLoading || 'Loading…';
    var empty = words.selectEmpty || 'Nothing matches that.';
    var failed = words.selectFailed || 'Could not load the list. Type again to retry.';

    var counter = 0;

    function build(select) {
        var id = select.id || 'searchable-' + (++counter);
        var listId = id + '-options';

        var wrap = document.createElement('div');
        wrap.className = 'searchable-select';

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control searchable-select__input';
        input.id = id + '-search';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', listId);
        input.setAttribute('aria-autocomplete', 'list');

        var describedBy = select.getAttribute('aria-describedby');
        if (describedBy) input.setAttribute('aria-describedby', describedBy);
        if (select.getAttribute('aria-label')) input.setAttribute('aria-label', select.getAttribute('aria-label'));

        var list = document.createElement('ul');
        list.className = 'searchable-select__list';
        list.id = listId;
        list.setAttribute('role', 'listbox');
        list.hidden = true;

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(input);
        wrap.appendChild(list);

        select.classList.add('searchable-select__native');
        // The box is the way in from the keyboard now, so the select leaves the
        // tab order but stays the value that is submitted.
        select.tabIndex = -1;

        return { input: input, list: list, listId: listId };
    }

    function label(select) {
        return select.selectedIndex >= 0 ? select.options[select.selectedIndex].text.trim() : '';
    }

    function enhance(select) {
        var url = select.getAttribute('data-search-url');
        if (!url || select.dataset.searchableReady === 'true') return;
        select.dataset.searchableReady = 'true';

        var parts = build(select);
        var input = parts.input;
        var list = parts.list;

        var controller = null;
        var timer = null;
        var rows = [];
        var active = -1;

        input.value = label(select);

        function close() {
            list.hidden = true;
            list.innerHTML = '';
            rows = [];
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }

        function message(text) {
            list.innerHTML = '';
            var item = document.createElement('li');
            item.className = 'searchable-select__empty';
            item.textContent = text;
            list.appendChild(item);
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function highlight() {
            Array.prototype.forEach.call(list.querySelectorAll('[role="option"]'), function (option, index) {
                var on = index === active;
                option.setAttribute('aria-current', on ? 'true' : 'false');
                if (on) {
                    input.setAttribute('aria-activedescendant', option.id);
                    if (option.scrollIntoView) option.scrollIntoView({ block: 'nearest' });
                }
            });
            if (active < 0) input.removeAttribute('aria-activedescendant');
        }

        function choose(row) {
            select.value = row.value;
            input.value = row.label;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            input.focus();
        }

        function render(results) {
            list.innerHTML = '';
            rows = results;
            active = -1;

            if (!results.length) {
                message(empty);
                return;
            }

            results.forEach(function (row, index) {
                var option = document.createElement('li');
                option.className = 'searchable-select__option';
                option.id = parts.listId + '-' + index;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', String(row.value === select.value));
                option.setAttribute('aria-current', 'false');
                option.dataset.index = String(index);
                option.textContent = row.label;
                // mousedown, not click: the box loses focus before a click lands.
                option.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    choose(row);
                });
                list.appendChild(option);
            });

            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function load(term) {
            if (controller) controller.abort();
            controller = new AbortController();

            var address = new URL(url, window.location.origin);
            if (term !== '') address.searchParams.set('q', term);
            (select.getAttribute('data-search-params') || '').split('&').forEach(function (pair) {
                if (pair === '') return;
                var bits = pair.split('=');
                address.searchParams.set(decodeURIComponent(bits[0]), decodeURIComponent(bits[1] || ''));
            });

            input.setAttribute('aria-busy', 'true');

            fetch(address.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function (body) {
                input.removeAttribute('aria-busy');
                render(Array.isArray(body.results) ? body.results : []);
            }).catch(function (error) {
                if (error && error.name === 'AbortError') return;
                input.removeAttribute('aria-busy');
                message(failed);
            });
        }

        function open() {
            if (!list.hidden) return;
            // The box shows the row that is chosen, so typing has to replace it
            // rather than land after it: selecting the text means the first
            // letter typed is the first letter of the search.
            if (input.value === label(select)) {
                input.select();
            }
            message(loading);
            load(input.value === label(select) ? '' : input.value.trim());
        }

        input.addEventListener('focus', open);

        // A click would put the caret at the end of the chosen row's name and
        // collapse the selection, so the first letter typed would land after
        // it. Taking the mousedown means the box opens with its text selected
        // and the next key replaces it.
        input.addEventListener('mousedown', function (event) {
            if (document.activeElement === input) return;
            event.preventDefault();
            input.focus();
            input.select();
        });

        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            var term = input.value.trim();
            timer = window.setTimeout(function () { load(term); }, 200);
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                if (list.hidden) {
                    open();
                    event.preventDefault();
                    return;
                }
                if (!rows.length) return;
                event.preventDefault();
                active = event.key === 'ArrowDown'
                    ? (active + 1) % rows.length
                    : (active <= 0 ? rows.length - 1 : active - 1);
                highlight();
                return;
            }

            if (event.key === 'Enter') {
                if (!list.hidden && active >= 0 && rows[active]) {
                    event.preventDefault();
                    choose(rows[active]);
                }
                return;
            }

            if (event.key === 'Escape') {
                if (!list.hidden) {
                    event.preventDefault();
                    input.value = label(select);
                    close();
                }
                return;
            }

            if (event.key === 'Tab') close();
        });

        input.addEventListener('blur', function () {
            // A mousedown on a row runs first; anything else puts the box back
            // to the row that is actually chosen.
            window.setTimeout(function () {
                input.value = label(select);
                close();
            }, 120);
        });
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('select[data-searchable]'), enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
