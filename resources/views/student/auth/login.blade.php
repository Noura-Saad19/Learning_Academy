@extends('front.layout')

@section('title', 'Student login')

@section('meta_description', 'Log in to your Learning Academy student account to see the courses you have asked for and the status of each request.')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => 'Student Login',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'Login'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>student area</p>
                        <h2>Log in to your account</h2>
                    </div>
                    <p class="text-center mb-4">Track your course requests and their status.</p>

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.doLogin')}}">
                        @csrf
                        <p class="small text-muted">All fields are required.</p>
                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" name="email" placeholder="name@example.com" type="email"
                                   value="{{old('email')}}" maxlength="191"
                                   autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="Your password" type="password"
                                       autocomplete="current-password" aria-required="true" required>
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Log in</button>
                    </form>

                    <p class="mt-3"><a href="{{route('student.password.request')}}">Forgot your password?</a></p>

                    <p class="mt-4">No account yet? <a href="{{route('student.register')}}">Create one</a> with the email you used to enroll.</p>

                    <p>Not confirmed your address yet? <a href="{{route('student.verification.notice')}}">Ask for a new verification link</a>.</p>
                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
