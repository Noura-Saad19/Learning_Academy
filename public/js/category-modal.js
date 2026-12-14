/*
 * The category forms on the dashboard's category list.
 *
 * Add and rename are one field each, so they are boxes over the list rather
 * than screens of their own. Bootstrap's modal does the opening, closing, Esc
 * and backdrop; this file does the two things it cannot know:
 *
 *  - the Edit button tells the one edit box which category it is for, so a
 *    page of fifteen categories does not carry fifteen copies of the form;
 *  - the box a refused post came back to opens on its own, with what was typed
 *    still in it, and the first field takes the focus.
 */
(function () {
    'use strict';

    function focusFirst(modal) {
        var field = modal.querySelector('[data-autofocus]');

        if (!field) {
            return;
        }

        modal.addEventListener('shown.bs.modal', function () {
            field.focus();
            field.select();
        }, { once: true });
    }

    function fillEdit(modal, button) {
        var id = button.getAttribute('data-category-id') || '';
        var name = button.getAttribute('data-category-name') || '';
        var idField = modal.querySelector('[data-edit-field="id"]');
        var nameField = modal.querySelector('[data-edit-field="name"]');
        var title = modal.querySelector('[data-edit-title]');
        var error = modal.querySelector('#edit-name-error');

        if (idField) {
            idField.value = id;
        }

        if (nameField) {
            nameField.value = name;
            nameField.classList.remove('is-invalid');
        }

        if (title) {
            title.textContent = name;
        }

        // The sentence a previous refusal left in the box belongs to the
        // category it was about, not to the one being opened now.
        if (error) {
            error.textContent = '';
        }
    }

    document.addEventListener('show.bs.modal', function (event) {
        var modal = event.target;
        var button = event.relatedTarget;

        if (!modal || modal.id !== 'category-edit' || !button) {
            return;
        }

        fillEdit(modal, button);
    });

    // A box the server asked to be open - a link straight to a form, or a
    // post that came back refused - opens as soon as the page is ready.
    document.addEventListener('DOMContentLoaded', function () {
        var open = document.querySelectorAll('.modal[data-open-now]');

        Array.prototype.forEach.call(open, function (modal) {
            if (modal.id === 'category-edit') {
                var idField = modal.querySelector('[data-edit-field="id"]');
                var nameField = modal.querySelector('[data-edit-field="name"]');
                var title = modal.querySelector('[data-edit-title]');

                if (title && nameField && nameField.value) {
                    title.textContent = nameField.value;
                }

                if (idField && !idField.value) {
                    idField.value = modal.getAttribute('data-edit-id') || '';
                }
            }

            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });

        Array.prototype.forEach.call(document.querySelectorAll('.modal[data-open-now]'), focusFirst);
    });

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-bs-target="#category-edit"]') : null;

        // Without Bootstrap's data API the link still works: it goes to the
        // edit address, which opens this page with the box already up.
        if (!button) {
            return;
        }
    });
})();
