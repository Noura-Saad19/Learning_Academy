@extends('trainer.layout')
@section('title', 'Trainer sign in')
@section('main-class', 'auth-shell')
@section('content')
    <div class="auth-layout">
        <section class="auth-intro">
            <p class="eyebrow">{{ __('trainer.login.eyebrow') }}</p>
            <h1>{{ __('trainer.login.hero_title') }}<br>{{ __('trainer.login.hero_lead') }}</h1>
            <p>{{ __('trainer.login.hero_body') }}</p>
            <div class="intro-label"><span aria-hidden="true"></span> For Learning Academy trainers</div>
        </section>
        <section class="card auth-card" aria-labelledby="login-heading">
            <h2 id="login-heading">{{ __('trainer.login.title') }}</h2>
            <p class="muted">{{ __('trainer.login.subtitle') }}</p>
            <form method="post" action="{{ route('trainer.login.store') }}" class="form-stack">
                @csrf
                <label for="email">{{ __('trainer.login.email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="191" autocomplete="username" required @error('email') aria-invalid="true" @enderror placeholder="{{ __('placeholders.email') }}">
                <label for="password">{{ __('trainer.login.password') }}</label>
                <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror placeholder="{{ __('placeholders.password') }}">
                <button type="submit" class="button button-primary">{{ __('trainer.login.submit') }}</button>
            </form>
            <a class="auth-link" href="{{ route('trainer.password.request') }}">{{ __('trainer.login.forgot_prompt') }}</a>
        </section>
    </div>
@endsection
