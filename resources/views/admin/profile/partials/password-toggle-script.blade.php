{{-- One handler for every show/hide button on the page. Without JavaScript the
     fields simply stay masked and the forms still work. --}}
<script>
    (function () {
        var buttons = document.querySelectorAll('.password-toggle');
        var showLabel = @json(__('common.show_password'));
        var hideLabel = @json(__('common.hide_password'));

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
                button.setAttribute('aria-label', showing ? hideLabel : showLabel);
                button.setAttribute('title', showing ? hideLabel : showLabel);

                field.focus();
            });
        });
    })();
</script>
