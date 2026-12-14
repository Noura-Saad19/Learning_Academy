/* Enhance the ordinary GET forms and links with server-rendered list updates. */
(function () {
    'use strict';

    if (!window.fetch || !window.URLSearchParams || !window.DOMParser || !history.pushState) return;

    // One page can carry more than one list, each with its own filters and its
    // own region to replace: the trainer's overview has the requests queue and
    // the course list side by side. Every list marked data-ajax-list is set up
    // on its own, so one mechanism serves them all and neither form reloads the
    // page to filter the other.
    function enhance(root) {
    const form = root.querySelector('[data-list-form]');
    const notice = root.querySelector('[data-list-notice]');
    const results = root.querySelector('[data-list-part="results"]');
    const parts = Array.from(root.querySelectorAll('[data-list-part]'));
    if (!form || !notice || !results) return;

    const search = form.elements.namedItem('q');
    // The three status words come from the page, so the notice speaks its language.
    const words = document.body.dataset;
    let requestId = 0;
    let controller;
    let pending;
    let shown = location.href;

    function stop() {
        requestId++;
        if (controller) controller.abort();
        pending = null;
        results.removeAttribute('aria-busy');
    }

    function formUrl() {
        const url = new URL(form.action);
        const category = form.dataset.listCategory;
        for (const [name, value] of new FormData(form)) {
            const trimmed = value.trim();
            if (trimmed !== '' && !(name === 'category_id' && trimmed === category)) {
                url.searchParams.append(name, trimmed);
            }
        }
        return url;
    }

    function syncForm(fresh, keepSearch) {
        form.action = fresh.action;
        if (fresh.dataset.listCategory) form.dataset.listCategory = fresh.dataset.listCategory;
        for (const input of form.querySelectorAll('input[type="hidden"]')) input.remove();
        for (const input of fresh.querySelectorAll('input[type="hidden"]')) form.prepend(input.cloneNode(true));
        for (const select of form.querySelectorAll('select[name]')) {
            const next = fresh.elements.namedItem(select.name);
            if (next) select.value = next.value;
        }
        if (!keepSearch && search) search.value = fresh.elements.namedItem('q').value;

        const clear = form.querySelector('[data-list-clear]');
        const nextClear = fresh.querySelector('[data-list-clear]');
        if (clear && nextClear) {
            clear.href = nextClear.href;
            clear.hidden = nextClear.hidden;
        }
    }

    async function load(url, {fromHistory = false, keepSearch = false, focus = false} = {}) {
        if (!fromHistory && pending === url.href) return;
        if (!fromHistory && shown === url.href && !notice.textContent && !pending && !focus) return;
        stop();
        const mine = requestId;
        controller = window.AbortController ? new AbortController() : null;
        pending = url.href;
        const typed = search && search.value;
        results.setAttribute('aria-busy', 'true');
        notice.textContent = words.listLoading || 'Loading results…';

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'},
                signal: controller ? controller.signal : undefined
            });
            if (!response.ok || new URL(response.url).origin !== location.origin) throw new Error('List request failed');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (mine !== requestId) return;
            const fresh = page.getElementById(root.id);
            const freshForm = fresh && fresh.querySelector('[data-list-form]');
            const selectedCategory = url.searchParams.get('category_id');
            if (!freshForm || (response.redirected && (!selectedCategory || freshForm.dataset.listCategory !== selectedCategory))) {
                throw new Error('List response missing');
            }
            const updates = parts.map(part => fresh.querySelector('[data-list-part="' + part.dataset.listPart + '"]'));
            if (updates.some(part => !part)) throw new Error('List response incomplete');

            shown = response.url;
            if (!fromHistory && shown !== location.href) history.pushState(null, '', shown);
            if (fromHistory && shown !== location.href) history.replaceState(null, '', shown);
            // Adopt the server's URLs as written, rather than resolving relative URLs against the parsed document.
            freshForm.setAttribute('action', new URL(freshForm.getAttribute('action'), shown).href);
            const freshClear = freshForm.querySelector('[data-list-clear]');
            if (freshClear) freshClear.setAttribute('href', new URL(freshClear.getAttribute('href'), shown).href);
            syncForm(freshForm, keepSearch && search.value === typed);
            parts.forEach((part, i) => part.replaceChildren(...updates[i].childNodes));
            notice.textContent = words.listUpdated || 'Results updated.';
            if (focus) results.focus({preventScroll: true});
        } catch (error) {
            if (mine !== requestId) return;
            if (fromHistory) {
                // Do not leave results for the old entry visible at a new URL.
                location.reload();
                return;
            }
            notice.textContent = words.listFailed || 'Could not update the results. Try again.';
        } finally {
            if (mine === requestId) {
                pending = null;
                results.removeAttribute('aria-busy');
            }
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        load(formUrl());
    });
    // Typing does not search. The list updates when the form is submitted
    // (Enter in the search box, or the Search button) and when a select changes.
    form.addEventListener('change', function (event) {
        if (event.target.matches('select')) load(formUrl());
    });
    root.addEventListener('click', function (event) {
        const link = event.target.closest('a[data-list-link]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.shiftKey ||
            event.metaKey || event.altKey || link.target || link.origin !== location.origin) return;
        event.preventDefault();
        const url = new URL(link.href);
        if (link.hasAttribute('data-list-filter') && search) {
            const term = search.value.trim();
            if (term) url.searchParams.set('q', term);
            else url.searchParams.delete('q');
        }
        load(url, {focus: true});
    });
    window.addEventListener('popstate', () => load(new URL(location.href), {fromHistory: true}));
    }

    document.querySelectorAll('[data-ajax-list]').forEach(enhance);
})();
