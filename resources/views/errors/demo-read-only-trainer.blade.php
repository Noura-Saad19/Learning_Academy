@extends('trainer.layout')
@section('title', __('errors.demo_read_only.title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}">{{ __('errors.demo_read_only.workspace') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('errors.demo_read_only.title') }}</p>
            <h1>{{ __('errors.demo_read_only.heading') }}</h1>
            <p>{{ __('errors.demo_read_only.body') }}</p>
        </div>
    </section>

    <div class="card">
        <div class="empty">
            <h3>{{ __('errors.demo_read_only.locked_title') }}</h3>
            <p>{{ __('errors.demo_read_only.locked_body') }}</p>
            <p class="mt-3">
                <a class="button button-primary" href="{{ route('trainer.dashboard') }}">{{ __('errors.demo_read_only.workspace') }}</a>
                <a class="button button-quiet" href="{{ route('front.homepage') }}">{{ __('errors.demo_read_only.back_home') }}</a>
            </p>
        </div>
    </div>
@endsection
