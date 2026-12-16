@extends('front.layout')

@section('title', 'Student login')

@section('meta_description', __('student.meta.login', ['academy' => \App\Support\Academy::name()]))

@section('content')

    {{-- the page's own heading: the trail's heading is the h1 --}}
    @include('front.inc.breadcrumb', [
        'heading' => __('student.login.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_login')],
        ],
        'level' => 1,
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>{{ __('student.eyebrow') }}</p>
                        <h2>{{ __('student.login.title') }}</h2>
                    </div>
                    <p class="text-center mb-4">{{ __('student.login.subtitle') }}</p>

                    @include('front.inc.errors')

                    {{-- Shown only when the address just typed belongs to a
                         trainer or an admin who proved that account's
                         password, so it points at the door that will work. --}}
                    @if(in_array(session('staff_door'), ['trainer', 'admin'], true))
                        <p class="text-center">
                            <a href="{{ route(session('staff_door').'.login') }}">
                                {{ session('staff_door') === 'trainer' ? __('student.login.trainer_login') : __('student.login.admin_login') }}
                            </a>
                        </p>
                    @endif

                    <form method="post" action="{{route('student.doLogin')}}">
                        @csrf
                        <p class="small text-muted">{{ __('common.all_fields_required') }}</p>
                        <div class="form-group">
                            <label for="email">{{ __('student.login.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" placeholder="{{ __('placeholders.email') }}" name="email" type="email"
                                   value="{{old('email')}}" maxlength="191"
                                   autocomplete="email" aria-required="true" required>
                        </div>
                        <div class="form-group">
                            <label for="password">{{ __('student.login.password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="{{ __('placeholders.password') }}" type="password"
                                       autocomplete="current-password" aria-required="true" required>
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                        </div>
                        <button type="submit" class="btn_1 mt-3">{{ __('student.login.submit') }}</button>
                    </form>

                    <p class="mt-3"><a href="{{route('student.password.request')}}">{{ __('student.login.forgot') }}</a></p>

                    @if(config('demo.enabled'))
                        {{-- The demo way in: one button, and the server signs the
                             account in. Nothing on this page names an address. --}}
                        <hr class="mt-4">
                        <p class="small text-muted mb-2">{{ __('demo.heading') }}</p>
                        @include('partials.demo-login-form', [
                            'role' => 'student',
                            'label' => __('demo.student_button'),
                            'buttonClass' => 'btn_2',
                        ])
                    @endif

                    <p class="mt-4">{{ __('student.login.no_account') }} <a href="{{route('student.register')}}">{{ __('student.login.create_one') }}</a> {{ __('student.login.create_hint') }}</p>

                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
