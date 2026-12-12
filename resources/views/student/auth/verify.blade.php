@extends('front.layout')
@section('content')

    <section class="breadcrumb breadcrumb_bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb_iner text-center">
                        <div class="breadcrumb_iner_item">
                            <h2>Verify Your Email</h2>
                            <p>Homepage<span>/</span>Student<span>/</span>Verify</p>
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
                        <p>one more step</p>
                        <h2>Check your inbox</h2>
                    </div>
                    <p class="text-center mb-4">
                        We sent a link to
                        <strong>{{$student->email ?? 'your email address'}}</strong>.
                        Open it to confirm the address. The link works for
                        {{intdiv(\App\Mail\StudentVerifyEmail::LINK_LIFETIME_MINUTES, 60)}} hours.
                    </p>

                    @if(session('status'))
                        <div class="alert alert-success">{{session('status')}}</div>
                    @endif

                    @include('front.inc.errors')

                    <p class="text-center">Until the address is confirmed you cannot sign in or see your enrollment requests.</p>

                    <h4 class="mt-5 mb-3">Need a new link?</h4>
                    <form method="post" action="{{route('student.verification.send')}}">
                        @csrf
                        <p class="small text-muted">All fields are required.</p>
                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" name="email" type="email"
                                   value="{{old('email', $student->email ?? '')}}"
                                   maxlength="191" autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" type="password"
                                       autocomplete="current-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">We ask for it so nobody can flood your inbox.</small>
                        </div>
                        <button type="submit" class="btn_1 mt-3">Send a new link</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">Back to login</a></p>
                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
