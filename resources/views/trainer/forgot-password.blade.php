@extends('trainer.layout')
@section('title', 'Request a trainer password link')
@section('main-class', 'auth-shell')
@section('content')
    <section class="card auth-card auth-narrow">
        <p class="eyebrow">{{ __('trainer.auth.eyebrow') }}</p>
        <h1>{{ __('trainer.forgot.title') }}</h1>
        <p class="muted">{{ __('trainer.forgot.body') }}</p>
        <form method="post" action="{{ route('trainer.password.email') }}" class="form-stack">
            @csrf
            <label for="email">{{ __('trainer.forgot.email') }}</label>
            <input id="email" name="email" type="email" value="{{ form_old('trainer', 'email') }}" maxlength="191" autocomplete="username" required @error('email', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.email') }}">
            <button type="submit" class="button button-primary">{{ __('trainer.forgot.submit') }}</button>
        </form>
        <a class="auth-link" href="{{ route('trainer.login') }}">{{ __('trainer.auth.back') }}</a>
    </section>
@endsection
