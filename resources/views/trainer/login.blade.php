@extends('trainer.layout')
@section('title', 'Trainer sign in')
@section('main-class', 'auth-shell')
@section('content')
    @php($inlineFields = ['email', 'password'])
    <div class="auth-layout">
        <section class="auth-intro">
            <p class="eyebrow">{{ __('trainer.login.eyebrow') }}</p>
            <h1>{{ __('trainer.login.hero_title') }}<br>{{ __('trainer.login.hero_lead') }}</h1>
            <p>{{ __('trainer.login.hero_body') }}</p>
            <div class="intro-label"><span aria-hidden="true"></span> {{ __('trainer.login.audience', ['academy' => \App\Support\Academy::name()]) }}</div>
        </section>
        <section class="card auth-card" aria-labelledby="login-heading">
            <h2 id="login-heading">{{ __('trainer.login.title') }}</h2>
            <p class="muted">{{ __('trainer.login.subtitle') }}</p>
            <form method="post" action="{{ route('trainer.login.store') }}" class="form-stack">
                @csrf
                <label for="email">{{ __('trainer.login.email') }} <span class="req" aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="191" autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror placeholder="{{ __('placeholders.email') }}" aria-required="true">
                @error('email')
                    <p class="field-error" id="email-error">{{ implode(' ', $errors->get('email')) }}</p>
                @enderror
                <label for="password">{{ __('trainer.login.password') }} <span class="req" aria-hidden="true">*</span></label>
                <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror placeholder="{{ __('placeholders.password') }}" aria-required="true">
                @error('password')
                    <p class="field-error" id="password-error">{{ implode(' ', $errors->get('password')) }}</p>
                @enderror
                <button type="submit" class="button button-primary">{{ __('trainer.login.submit') }}</button>
            </form>
            <a class="auth-link" href="{{ route('trainer.password.request') }}">{{ __('trainer.login.forgot_prompt') }}</a>

            @if(config('demo.enabled'))
                {{-- The demo way in: one button, and the server signs the account
                     in. Nothing on this page names an address. --}}
                <p class="muted">{{ __('demo.heading') }}</p>
                @include('partials.demo-login-form', [
                    'role' => 'trainer',
                    'label' => __('demo.trainer_button'),
                    'buttonClass' => 'button button-outline',
                    'formClass' => 'form-stack',
                ])

                {{-- Signing out of the workspace lands here, and this page is the
                     workspace's own, which carries no link to the academy's
                     public site. A visitor who came in through the demo has no
                     other way back to it. --}}
                <a class="auth-link" href="{{ route('front.homepage') }}">{{ __('trainer.login.back_to_site') }}</a>
            @endif
        </section>
    </div>
@endsection
