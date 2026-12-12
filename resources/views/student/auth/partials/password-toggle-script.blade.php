{{-- One handler for every show/hide button on the page. --}}
<script>
    (function () {
        var buttons = document.querySelectorAll('.password-toggle');

        Array.prototype.forEach.call(buttons, function (button) {
            var field = document.getElementById(button.getAttribute('data-target'));
            var eyeOpen = button.querySelector('.password-toggle-show');
            var eyeClosed = button.querySelector('.password-toggle-hide');

            if (! field || ! eyeOpen || ! eyeClosed) {
                return;
            }

            button.addEventListener('click', function () {
                var showing = field.type === 'password';

                field.type = showing ? 'text' : 'password';
                eyeOpen.style.display = showing ? 'none' : '';
                eyeClosed.style.display = showing ? '' : 'none';
                button.setAttribute('aria-pressed', showing ? 'true' : 'false');
                button.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
                button.setAttribute('title', showing ? 'Hide password' : 'Show password');

                // Keep the caret where the visitor left it.
                field.focus();
            });
        });
    })();
</script>
