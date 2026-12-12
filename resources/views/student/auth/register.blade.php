@extends('front.layout')

@section('title', 'Create a student account')

@section('meta_description', 'Create your Learning Academy student account with the email you enrolled with, then track your course requests.')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('student.register.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_register')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>{{ __('student.eyebrow') }}</p>
                        <h2>{{ __('student.register.title') }}</h2>
                    </div>
                    <p class="text-center mb-4">{{ __('student.register.subtitle') }}</p>

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.doRegister')}}">
                        @csrf
                        <p class="small text-muted">{{ __('common.all_fields_required') }}</p>
                        <div class="form-group">
                            <label for="name">{{ __('student.register.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="name" name="name" type="text" value="{{old('name')}}"
                                   maxlength="191" autocomplete="name" aria-required="true" required placeholder="{{ __('placeholders.person_name') }}">
                        </div>
                        <div class="form-group">
                            <label for="email">{{ __('student.register.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" placeholder="{{ __('placeholders.email') }}" name="email" type="email" value="{{old('email')}}"
                                   maxlength="191" autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">{{ __('student.register.password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="{{ __('placeholders.pw_min8') }}" type="password"
                                       minlength="8" autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">
                                {{ __('student.register.password_help') }}
                            </small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">{{ __('student.register.confirm') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation" placeholder="{{ __('placeholders.pw_again') }}" type="password"
                                       minlength="8" autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-confirmation-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                            <small id="password-confirmation-help" class="form-text text-muted">{{ __('student.register.confirm_help') }}</small>
                        </div>
                        <button type="submit" class="btn_1 mt-3">{{ __('student.register.submit') }}</button>
                    </form>

                    <p class="mt-4">{{ __('student.register.have_account') }} <a href="{{route('student.login')}}">{{ __('student.register.login') }}</a>.</p>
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

            var messages = @json(__('student.password_rules'));

            var rules = [
                { test: function (v) { return v.length >= 8; }, label: messages.length },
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

    @include('student.auth.partials.password-toggle-script')

@endsection
