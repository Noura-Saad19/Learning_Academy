@extends('trainer.layout')
@section('title', 'Request a trainer password link')
@section('main-class', 'auth-shell')
@section('content')
    <section class="card auth-card auth-narrow">
        <p class="eyebrow">ACCOUNT ACCESS</p>
        <h1>Set or reset your password</h1>
        <p class="muted">Enter the email linked by the academy. If it’s registered, we’ll email you a one-time link.</p>
        <form method="post" action="{{ route('trainer.password.email') }}" class="form-stack">
            @csrf
            <label for="email">Trainer email address</label>
            <input id="email" name="email" placeholder="name@example.com" type="email" value="{{ old('email') }}" maxlength="191" autocomplete="username" required @error('email') aria-invalid="true" @enderror>
            <button type="submit" class="button button-primary">Email me a password link</button>
        </form>
        <a class="auth-link" href="{{ route('trainer.login') }}">Back to sign in</a>
    </section>
@endsection
