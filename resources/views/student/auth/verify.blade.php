@extends('front.layout')

@section('title', 'Verify your email')

@section('meta_description', 'Confirm the email address on your Learning Academy student account so you can log in and track your course requests.')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('student.verify.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_verify')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>{{ __('student.verify.eyebrow') }}</p>
                        <h2>{{ __('student.verify.title') }}</h2>
                    </div>
                    <p class="text-center mb-4">
                        {{ __('student.verify.sent_to', ['email' => '']) }}<strong>{{$student->email ?? __('student.verify.unknown_email')}}</strong>{{ __('student.verify.link_lifetime', ['hours' => intdiv(\App\Mail\StudentVerifyEmail::LINK_LIFETIME_MINUTES, 60)]) }}
                    </p>

                    @if(session('student_status'))
                        <div class="alert alert-success">{{session('student_status')}}</div>
                    @endif

                    @include('front.inc.errors', ['area' => 'student'])

                    <p class="text-center">{{ __('student.verify.until_confirmed') }}</p>

                    <h4 class="mt-5 mb-3">{{ __('student.verify.need_new_link') }}</h4>
                    <form method="post" action="{{route('student.verification.send')}}">
                        @csrf
                        <p class="small text-muted">{{ __('common.all_fields_required') }}</p>
                        <div class="form-group">
                            <label for="email">{{ __('student.verify.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" placeholder="{{ __('placeholders.email') }}" name="email" type="email"
                                   value="{{form_old('student', 'email', $student->email ?? '')}}"
                                   maxlength="191" autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">{{ __('student.verify.password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="{{ __('placeholders.password') }}" type="password"
                                       autocomplete="current-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">{{ __('student.verify.password_help') }}</small>
                        </div>
                        <button type="submit" class="btn_1 mt-3">{{ __('student.verify.send') }}</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">{{ __('student.verify.back_to_login') }}</a></p>
                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
