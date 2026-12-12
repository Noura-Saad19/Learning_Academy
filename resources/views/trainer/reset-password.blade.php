@extends('trainer.layout')
@section('title', 'Set your trainer password')
@section('main-class', 'auth-shell')
@section('content')
    <section class="card auth-card auth-narrow">
        <p class="eyebrow">ACCOUNT ACCESS</p>
        <h1>Set your trainer password</h1>
        <form method="post" action="{{ route('trainer.password.update') }}" class="form-stack">
            @csrf
            @include('trainer.partials.new-password')
            <button type="submit" class="button button-primary">Save password</button>
        </form>
        <a class="auth-link" href="{{ route('trainer.password.request') }}">Request a new link</a>
    </section>
@endsection
