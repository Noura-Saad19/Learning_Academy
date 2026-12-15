@extends('front.layout')
@section('styles')
    <style>
        /* Keep Edge's built-in reveal control from duplicating the shared toggle. */
        input[type="password"]::-ms-reveal {
            display: none;
        }
    </style>
@endsection

@section('content')

    {{-- the page's own heading: the trail's heading is the h1 --}}
    @include('front.inc.breadcrumb', [
        'heading' => __('student.reset.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.crumb_login'), 'url' => route('student.login')],
            ['label' => __('student.reset.crumb')],
        ],
        'level' => 1,
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section_tittle text-center">
                        <p>{{ __('student.eyebrow') }}</p>
                        <h2>{{ __('student.reset.title') }}</h2>
                    </div>
                    <p class="text-center mb-4">{{ __('student.reset.body', ['email' => $student->email]) }}</p>

                    @include('front.inc.errors')

                    {{-- posted back to the signed address it came from, so the
                         signature and the expiry are checked again --}}
                    <form method="post" action="{{$action}}">
                        @csrf
                        <p class="small text-muted">{{ __('student.reset.all_fields') }}</p>
                        <div class="form-group">
                            <label for="password">{{ __('student.reset.new_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" placeholder="{{ __('placeholders.new_password') }}" type="password"
                                       autocomplete="new-password" aria-required="true" required
                                       aria-describedby="password-help">
                                @include('student.auth.partials.password-toggle', ['target' => 'password'])
                            </div>
                            <small id="password-help" class="form-text text-muted">
                                {{ __('student.reset.password_help') }}
                            </small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">{{ __('student.reset.confirm_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation" placeholder="{{ __('student.reset.confirm_password') }}" type="password"
                                       autocomplete="new-password" aria-required="true" required>
                                @include('student.auth.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                        </div>
                        <button type="submit" class="btn_1 mt-3">{{ __('student.reset.save') }}</button>
                    </form>

                    <p class="mt-4"><a href="{{route('student.login')}}">{{ __('student.reset.back_to_login') }}</a></p>
                </div>
            </div>
        </div>
    </section>

    @include('student.auth.partials.password-toggle-script')

@endsection
