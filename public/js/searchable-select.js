/* A long select becomes a dropdown with a search box in it.
 *
 * The select stays in the form and stays the field that is submitted. What
 * changes is how it looks and how it is used: a closed control shows the chosen
 * row, and opening it puts a search box above the list, so a list of forty
 * students is narrowed by typing instead of by scrolling.
 *
 * Two kinds of list, one component:
 *
 *   - a select that already prints its options is filtered in the browser, which
 *     is what a list of a few hundred rows needs and costs no request;
 *   - a select that carries data-search-url asks the endpoint as the visitor
 *     types, for the lists that are too long to print.
 *
 * Nothing here runs unless the select carries data-searchable, and nothing is
 * hidden until this script has run: with JavaScript off the plain select is what
 * the person uses, with every option in it.
 */
(function () {
    'use strict';

    var words = document.body.dataset;
    var loading = words.selectLoading || 'Loading…';
    var empty = words.selectEmpty || 'Nothing matches that.';
    var failed = words.selectFailed || 'Could not load the list. Type again to retry.';
    var placeholder = words.selectPlaceholder || 'Type to search';

    var counter = 0;

    function text(option) {
        return (option ? option.text : '').trim();
    }

    function normalise(value) {
        return String(value == null ? '' : value).toLowerCase();
    }

    function build(select) {
        var id = select.id || 'searchable-' + (++counter);

        var wrap = document.createElement('div');
        wrap.className = 'searchable-select';

        var control = document.createElement('button');
        control.type = 'button';
        control.className = 'searchable-select__control ' + select.className;
        control.id = id + '-control';
        control.setAttribute('aria-haspopup', 'listbox');
        control.setAttribute('aria-expanded', 'false');
        control.setAttribute('role', 'combobox');
        control.setAttribute('aria-controls', id + '-panel');

        var value = document.createElement('span');
        value.className = 'searchable-select__value';
        control.appendChild(value);

        var caret = document.createElement('span');
        caret.className = 'searchable-select__caret';
        caret.setAttribute('aria-hidden', 'true');
        control.appendChild(caret);

        var panel = document.createElement('div');
        panel.className = 'searchable-select__panel';
        panel.id = id + '-panel';
        panel.hidden = true;

        var search = document.createElement('input');
        search.type = 'text';
        search.className = 'searchable-select__search';
        search.id = id + '-search';
        search.autocomplete = 'off';
        search.spellcheck = false;
        search.placeholder = select.getAttribute('data-search-placeholder') || placeholder;
        search.setAttribute('aria-label', select.getAttribute('aria-label') || search.placeholder);
        search.setAttribute('aria-controls', id + '-options');

        var list = document.createElement('ul');
        list.className = 'searchable-select__list';
        list.id = id + '-options';
        list.setAttribute('role', 'listbox');

        panel.appendChild(search);
        panel.appendChild(list);

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(control);
        wrap.appendChild(panel);

        select.classList.add('searchable-select__native');
        // The control is the way in from the keyboard now; the select stays the
        // value that is submitted.
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        if (select.id) {
            // The page's own label still points at something it can name.
            var label = document.querySelector('label[for="' + select.id + '"]');
            if (label) label.setAttribute('for', control.id);
        }

        return { control: control, value: value, panel: panel, search: search, list: list };
    }

    function enhance(select) {
        if (select.dataset.searchableReady === 'true') return;
        select.dataset.searchableReady = 'true';

        var url = select.getAttribute('data-search-url');
        var parts = build(select);
        var control = parts.control;
        var value = parts.value;
        var panel = parts.panel;
        var search = parts.search;
        var list = parts.list;

        var rows = [];
        var active = -1;
        var controller = null;
        var timer = null;

        function label() {
            return select.selectedIndex >= 0 ? text(select.options[select.selectedIndex]) : '';
        }

        function show() {
            value.textContent = label();
            value.classList.toggle('searchable-select__value--empty', label() === '' || select.value === '');
        }

        function close() {
            panel.hidden = true;
            control.setAttribute('aria-expanded', 'false');
            control.focus();
        }

        function message(word) {
            list.innerHTML = '';
            rows = [];
            active = -1;
            var item = document.createElement('li');
            item.className = 'searchable-select__empty';
            item.textContent = word;
            list.appendChild(item);
        }

        function highlight() {
            Array.prototype.forEach.call(list.querySelectorAll('[role="option"]'), function (option, index) {
                var on = index === active;
                option.setAttribute('aria-current', on ? 'true' : 'false');
                if (on) {
                    control.setAttribute('aria-activedescendant', option.id);
                    if (option.scrollIntoView) option.scrollIntoView({ block: 'nearest' });
                }
            });
            if (active < 0) control.removeAttribute('aria-activedescendant');
        }

        function choose(row) {
            select.value = row.value;
            show();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            panel.hidden = true;
            control.setAttribute('aria-expanded', 'false');
            control.focus();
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
                option.id = list.id + '-' + index;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', String(row.value === select.value));
                option.setAttribute('aria-current', 'false');
                option.textContent = row.label;
                // mousedown, not click: the search box loses focus before a
                // click lands.
                option.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    choose(row);
                });
                list.appendChild(option);
            });

            highlight();
        }

        /** The options the select already holds, narrowed by what was typed. */
        function local(term) {
            var wanted = normalise(term);
            var results = [];

            Array.prototype.forEach.call(select.options, function (option) {
                if (option.disabled) return;
                var label = text(option);
                if (wanted !== '' && normalise(label).indexOf(wanted) === -1) return;
                results.push({ value: option.value, label: label });
            });

            render(results);
        }

        /** The rows an endpoint answers with, for a list too long to print. */
        function remote(term) {
            if (controller) controller.abort();
            controller = new AbortController();

            var address = new URL(url, window.location.origin);
            if (term !== '') address.searchParams.set('q', term);
            (select.getAttribute('data-search-params') || '').split('&').forEach(function (pair) {
                if (pair === '') return;
                var bits = pair.split('=');
                address.searchParams.set(decodeURIComponent(bits[0]), decodeURIComponent(bits[1] || ''));
            });

            message(loading);

            fetch(address.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function (body) {
                render(Array.isArray(body.results) ? body.results : []);
            }).catch(function (error) {
                if (error && error.name === 'AbortError') return;
                message(failed);
            });
        }

        function load(term) {
            if (url) {
                remote(term);
            } else {
                local(term);
            }
        }

        function open() {
            if (!panel.hidden) return;
            panel.hidden = false;
            control.setAttribute('aria-expanded', 'true');
            search.value = '';
            load('');
            search.focus();
        }

        show();

        control.addEventListener('click', function () {
            if (panel.hidden) open(); else close();
        });

        control.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });

        search.addEventListener('input', function () {
            window.clearTimeout(timer);
            var term = search.value.trim();
            timer = window.setTimeout(function () { load(term); }, url ? 200 : 0);
        });

        search.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                if (!rows.length) return;
                event.preventDefault();
                active = event.key === 'ArrowDown'
                    ? (active + 1) % rows.length
                    : (active <= 0 ? rows.length - 1 : active - 1);
                highlight();
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                if (rows[active]) choose(rows[active]);
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                return;
            }

            if (event.key === 'Tab') {
                panel.hidden = true;
                control.setAttribute('aria-expanded', 'false');
            }
        });

        // A click anywhere else closes the panel and leaves the choice alone.
        document.addEventListener('mousedown', function (event) {
            if (panel.hidden) return;
            if (parts.panel.contains(event.target) || control.contains(event.target)) return;
            panel.hidden = true;
            control.setAttribute('aria-expanded', 'false');
        });

        // A page script that changes the select keeps the control in step.
        select.addEventListener('change', show);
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
