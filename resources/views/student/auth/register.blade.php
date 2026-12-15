@extends('front.layout')

@section('title', 'Create a student account')

@section('meta_description', __('student.meta.register', ['academy' => \App\Support\Academy::name()]))

@section('content')

    {{-- the page's own heading: the trail's heading is the h1 --}}
    @include('front.inc.breadcrumb', [
        'heading' => __('student.register.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_register')],
        ],
        'level' => 1,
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

                    @if($course)
                        <p class="alert alert-info text-center">
                            {{ __('student.register.for_course', ['course' => $course->displayName()]) }}
                        </p>
                    @endif

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.doRegister')}}">
                        @csrf
                        @if($course)
                            {{-- the course the visitor came from, so the request
                                 they wanted is one click away after they verify --}}
                            <input type="hidden" name="course" value="{{ $course->id }}">
                        @endif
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
                            <label for="phone">{{ __('student.register.phone') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="phone" name="phone" type="tel" value="{{old('phone')}}"
                                   maxlength="20" autocomplete="tel" inputmode="tel" aria-required="true" required
                                   placeholder="{{ __('placeholders.phone') }}" aria-describedby="phone-help">
                            <small id="phone-help" class="form-text text-muted">{{ __('student.register.phone_help') }}</small>
                        </div>
                        <div class="form-group">
                            <label for="password">{{ __('student.register.password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="{{ __('placeholders.pw_min12') }}" type="password"
                                       minlength="12" autocomplete="new-password" aria-required="true" required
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
                                       minlength="12" autocomplete="new-password" aria-required="true" required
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

    @include('student.partials.password-rules-script')

    @include('student.auth.partials.password-toggle-script')

@endsection
