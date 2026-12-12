@extends('front.layout')
@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => 'Set a New Password',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'Login', 'url' => route('student.login')],
            ['label' => 'New password'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>student area</p>
                        <h2>Choose a new password</h2>
                    </div>
                    <p class="text-center mb-4">
                        Setting it for <strong>{{$student->email}}</strong>. The link works once.
                    </p>

                    @include('front.inc.errors')

                    {{-- posted back to the signed address it came from, so the
                         signature and the expiry are checked again --}}
                    <form method="post" action="{{$action}}">
                        @csrf
                        <p class="small text-muted">All fields are required.</p>
                        <div class="form-group">
                            <label for="password">New password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="Choose a new password" type="password"
                                       autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">
                                At least eight characters, with an upper and a lower case letter, a number and a symbol.
                            </small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Type it again <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Type the password again" type="password"
                                       autocomplete="new-password" aria-required="true" required>
                                @include('student.auth.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Save the new password</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">Back to login</a></p>
                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
