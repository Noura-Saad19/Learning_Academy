@extends('front.layout')
@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => 'Forgot Your Password',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'Login', 'url' => route('student.login')],
            ['label' => 'Forgot password'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>student area</p>
                        <h2>Set a new password</h2>
                    </div>
                    <p class="text-center mb-4">
                        Tell us the email address on your account and we will send you a link to set a new password.
                    </p>

                    @if(session('status'))
                        <div class="alert alert-success">{{session('status')}}</div>
                    @endif

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.password.email')}}">
                        @csrf
                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" name="email" placeholder="name@example.com" type="email"
                                   value="{{old('email')}}" maxlength="191"
                                   autocomplete="email" aria-required="true" required>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Email me a link</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">Back to login</a></p>
                    <p>No account yet? <a href="{{route('student.register')}}">Create one</a> with the email you used to enroll.</p>
                </div>
            </div>
        </div>
    </section>

@endsection
