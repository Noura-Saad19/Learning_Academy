@extends('front.layout')
@section('content')

    {{-- the page's own heading: the trail's heading is the h1 --}}
    @include('front.inc.breadcrumb', [
        'heading' => __('student.forgot.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_login'), 'url' => route('student.login')],
            ['label' => __('student.forgot.crumb')],
        ],
        'level' => 1,
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>{{ __('student.eyebrow') }}</p>
                        <h2>{{ __('student.forgot.title') }}</h2>
                    </div>
                    <p class="text-center mb-4">{{ __('student.forgot.body') }}</p>

                    @if(session('status'))
                        <div class="alert alert-success">{{session('status')}}</div>
                    @endif

                    @include('front.inc.errors')

                    <form method="post" action="{{route('student.password.email')}}">
                        @csrf
                        <div class="form-group">
                            <label for="email">{{ __('student.login.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control" id="email" placeholder="{{ __('placeholders.email') }}" name="email" type="email"
                                   value="{{old('email')}}" maxlength="191"
                                   autocomplete="email" aria-required="true" required>
                        </div>
                        <button type="submit" class="btn_1 mt-3">{{ __('student.forgot.submit') }}</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">{{ __('student.forgot.back_to_login') }}</a></p>
                    <p>{{ __('student.login.no_account') }} <a href="{{route('student.register')}}">{{ __('student.login.create_one') }}</a> {{ __('student.login.create_hint') }}</p>
                </div>
            </div>
        </div>
    </section>

@endsection
