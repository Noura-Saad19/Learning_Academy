@extends('front.layout')
@section('content')

    <section class="breadcrumb breadcrumb_bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb_iner text-center">
                        <div class="breadcrumb_iner_item">
                            <h2>Student Registration</h2>
                            <p>Homepage<span>/</span>Student<span>/</span>Register</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
                            <input class="form-control" id="name" name="name" type="text" value="{{old('name')}}"
                                   maxlength="191" autocomplete="name" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" name="email" type="email" value="{{old('email')}}"
                                   maxlength="191" autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="password" name="password" type="password"
                                   minlength="8" autocomplete="new-password" aria-required="true" required
                                   aria-describedby="password-help">
                            <small id="password-help" class="form-text text-muted">At least 8 characters.</small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirm password <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                                   minlength="8" autocomplete="new-password" aria-required="true" required
                                   aria-describedby="password-confirmation-help">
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
        // The two passwords are checked against each other before the form is
        // sent, so a mismatch shows on the field instead of after a round trip.
        (function () {
            var password = document.getElementById('password');
            var confirmation = document.getElementById('password_confirmation');

            if (! password || ! confirmation) {
                return;
            }

            function checkMatch() {
                var matches = confirmation.value === password.value;

                confirmation.setCustomValidity(
                    confirmation.value !== '' && ! matches ? 'The two passwords do not match.' : ''
                );
            }

            password.addEventListener('input', checkMatch);
            confirmation.addEventListener('input', checkMatch);
        })();
    </script>

@endsection
