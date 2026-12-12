@extends('trainer.layout')
@section('title', 'Trainer sign in')
@section('main-class', 'auth-shell')
@section('content')
    <div class="auth-layout">
        <section class="auth-intro">
            <p class="eyebrow">TRAINER WORKSPACE</p>
            <h1>Your courses.<br>Your classroom.</h1>
            <p>See who’s enrolled, answer learning requests, and manage your trainer profile in one place.</p>
            <div class="intro-label"><span aria-hidden="true"></span> For Learning Academy trainers</div>
        </section>
        <section class="card auth-card" aria-labelledby="login-heading">
            <h2 id="login-heading">Trainer sign in</h2>
            <p class="muted">Use the email linked to your trainer account.</p>
            <form method="post" action="{{ route('trainer.login.store') }}" class="form-stack">
                @csrf
                <label for="email">Email address</label>
                <input id="email" name="email" placeholder="name@example.com" type="email" value="{{ old('email') }}" maxlength="191" autocomplete="username" required @error('email') aria-invalid="true" @enderror>
                <label for="password">Password</label>
                <input id="password" name="password" placeholder="Your password" type="password" maxlength="72" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
                <button type="submit" class="button button-primary">Sign in</button>
            </form>
            <a class="auth-link" href="{{ route('trainer.password.request') }}">First time signing in or forgot your password?</a>
        </section>
    </div>
@endsection
