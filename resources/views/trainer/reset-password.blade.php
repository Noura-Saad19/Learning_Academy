@extends('trainer.layout')
@section('title', 'Set your trainer password')
@section('main-class', 'auth-shell')
@section('content')
    <section class="card auth-card auth-narrow">
        <p class="eyebrow">{{ __('trainer.auth.eyebrow') }}</p>
        <h1>{{ __('trainer.reset.title') }}</h1>
        <form method="post" action="{{ route('trainer.password.update') }}" class="form-stack">
            @csrf
            @include('trainer.partials.new-password')
            <button type="submit" class="button button-primary">{{ __('trainer.reset.save') }}</button>
        </form>
        <a class="auth-link" href="{{ route('trainer.password.request') }}">{{ __('trainer.reset.new_link') }}</a>
    </section>
@endsection
