{{--
    The password checked in the browser before the form is sent, so the
    visitor hears what is missing on the field instead of after a round trip.
    The server applies the same rules.

    Included once per page, on a page whose form has #password and
    #password_confirmation.
--}}
<script>
    (function () {
        var password = document.getElementById('password');
        var confirmation = document.getElementById('password_confirmation');

        if (! password || ! confirmation) {
            return;
        }

        function rule(pattern) {
            try {
                return new RegExp(pattern, 'u');
            } catch (e) {
                return null;
            }
        }

        var messages = @json(__('student.password_rules'));

        var rules = [
            // The minimum is the one the server enforces, read from the policy
            // itself, so the two cannot ask for different lengths.
            { test: function (v) { return v.length >= {{ \App\Rules\PasswordPolicy::MIN_LENGTH }}; }, label: messages.length },
            { test: function (v) { return rule('\\p{Lu}').test(v); }, label: messages.uppercase },
            { test: function (v) { return rule('\\p{Ll}').test(v); }, label: messages.lowercase },
            { test: function (v) { return rule('\\p{N}').test(v); }, label: messages.number },
            { test: function (v) { return rule('[\\p{Z}\\p{S}\\p{P}]').test(v); }, label: messages.symbol }
        ];

        function list(items) {
            if (items.length < 2) {
                return items.join('');
            }

            return items.slice(0, -1).join(messages.list_comma) + ' ' + messages.list_and + ' ' + items[items.length - 1];
        }

        function checkPassword() {
            if (password.value === '') {
                password.setCustomValidity('');

                return;
            }

            var missing = rules.filter(function (entry) {
                return ! entry.test(password.value);
            }).map(function (entry) {
                return entry.label;
            });

            password.setCustomValidity(
                missing.length ? messages.needs.replace(':missing', list(missing)) : ''
            );
        }

        function checkMatch() {
            var matches = confirmation.value === password.value;

            confirmation.setCustomValidity(
                confirmation.value !== '' && ! matches ? messages.mismatch : ''
            );
        }

        password.addEventListener('input', function () {
            checkPassword();
            checkMatch();
        });

        confirmation.addEventListener('input', checkMatch);
    })();
</script>
