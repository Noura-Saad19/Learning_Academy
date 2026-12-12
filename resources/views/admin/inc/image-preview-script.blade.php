{{--
    Fills the photo frame on a create or edit form as soon as a file is
    chosen, so the person saving it sees the picture before it is uploaded.
    The form keeps working without JavaScript: the frame then only shows the
    photo that is already saved.
--}}
<script>
    (function () {
        var inputs = document.querySelectorAll('[data-image-preview-input]');

        Array.prototype.forEach.call(inputs, function (input) {
            var form = input.closest('form');
            var box = form ? form.querySelector('[data-image-preview]') : null;

            if (!box) {
                return;
            }

            var img = box.querySelector('[data-image-preview-img]');
            var empty = box.querySelector('[data-image-preview-empty]');
            var saved = img.getAttribute('src') || '';

            var showSaved = function () {
                img.setAttribute('src', saved);

                if (saved) {
                    img.hidden = false;

                    if (empty) {
                        empty.hidden = true;
                    }
                }
            };

            input.addEventListener('change', function () {
                var file = input.files && input.files[0];

                if (!file) {
                    showSaved();
                    return;
                }

                img.setAttribute('src', URL.createObjectURL(file));
                img.hidden = false;

                if (empty) {
                    empty.hidden = true;
                }
            });
        });
    })();
</script>
