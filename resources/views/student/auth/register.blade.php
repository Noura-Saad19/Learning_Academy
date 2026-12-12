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
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input class="form-control" id="name" name="name" type="text" value="{{old('name')}}" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email address</label>
                            <input class="form-control" id="email" name="email" type="email" value="{{old('email')}}" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input class="form-control" id="password" name="password" type="password" required>
                            <small class="form-text text-muted">At least 8 characters.</small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Repeat password</label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Create account</button>
                    </form>

                    <p class="mt-4">Already have an account? <a href="{{route('student.login')}}">Log in</a>.</p>
                </div>
            </div>
        </div>
    </section>

@endsection
