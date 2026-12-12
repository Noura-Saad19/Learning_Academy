@extends('front.layout')

@section('title', 'Create a student account')

@section('meta_description', 'Create your Learning Academy student account with the email you enrolled with, then track your course requests.')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => 'Student Registration',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'Register'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>student area</p>
                        <h2>Create your account</h2>
                    </div>
                    <p class="text-center mb-4">Use the email you enrolled with.</p>

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.doRegister')}}">
                        @csrf
                        <p class="small text-muted">All fields are required.</p>
                        <div class="form-group">
                            <label for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="name" name="name" placeholder="e.g. Sara Ahmed" type="text" value="{{old('name')}}"
                                   maxlength="191" autocomplete="name" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" name="email" placeholder="name@example.com" type="email" value="{{old('email')}}"
                                   maxlength="191" autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="At least 8 characters" type="password"
                                       minlength="8" autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">
                                At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.
                            </small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirm password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Type the password again" type="password"
                                       minlength="8" autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-confirmation-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                            <small id="password-confirmation-help" class="form-text text-muted">Type the same password again.</small>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Create account</button>
                    </form>

                    <p class="mt-4">Already have an account? <a href="{{route('student.login')}}">Log in</a>.</p>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Checked in the browser before the form is sent, so the visitor hears
        // what is missing on the field instead of after a round trip. The
        // server applies the same rules through Laravel's Password rule.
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

            var rules = [
                { test: function (v) { return v.length >= 8; }, label: 'at least 8 characters' },
                { test: function (v) { return rule('\\p{Lu}').test(v); }, label: 'an uppercase letter' },
                { test: function (v) { return rule('\\p{Ll}').test(v); }, label: 'a lowercase letter' },
                { test: function (v) { return rule('\\p{N}').test(v); }, label: 'a number' },
                { test: function (v) { return rule('[\\p{Z}\\p{S}\\p{P}]').test(v); }, label: 'a symbol' }
            ];

            function list(items) {
                if (items.length < 2) {
                    return items.join('');
                }

                return items.slice(0, -1).join(', ') + ' and ' + items[items.length - 1];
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
                    missing.length ? 'The password needs ' + list(missing) + '.' : ''
                );
            }

            function checkMatch() {
                var matches = confirmation.value === password.value;

                confirmation.setCustomValidity(
                    confirmation.value !== '' && ! matches ? 'The two passwords do not match.' : ''
                );
            }

            password.addEventListener('input', function () {
                checkPassword();
                checkMatch();
            });

            confirmation.addEventListener('input', checkMatch);
        })();
    </script>

    @include('student.auth.partials.password-toggle-script')

@endsection
