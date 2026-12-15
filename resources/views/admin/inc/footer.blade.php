        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"
        integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p"
        crossorigin="anonymous"></script>
<script>
    // A delete asks before it runs, so one stray click cannot remove a record.
    // The wording lives on the form's data-confirm attribute.
    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (form.matches && form.matches('form[data-confirm]')
            && !window.confirm(form.getAttribute('data-confirm'))) {
            event.preventDefault();
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"
        integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF"
        crossorigin="anonymous"></script>

<script>
    // The sidebar is a drawer on a phone: the menu button opens it, the dimmed
    // page behind it or Escape closes it, and following a link closes it too so
    // the page underneath is not left scrolled behind a panel.
    (function () {
        var body = document.body;
        var toggle = document.querySelector('.admin-nav-toggle');
        var sidebar = document.getElementById('admin-sidebar');
        var backdrop = document.querySelector('.admin-nav-backdrop');

        if (!toggle || !sidebar) {
            return;
        }

        function setOpen(open) {
            body.classList.toggle('admin-nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () {
            setOpen(!body.classList.contains('admin-nav-open'));
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false);
            });
        }

        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });
    })();
</script>
<script src="{{ \App\Support\Asset::url('js/searchable-select.js') }}"></script>
@stack('scripts')
</body>

</html>
