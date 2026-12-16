@extends('admin.layout')
@section('title', __('errors.demo_read_only.title'))
@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('errors.demo_read_only.heading') }}</h1>
            <p class="page-sub">{{ __('errors.demo_read_only.body') }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.home') }}">{{ __('errors.demo_read_only.workspace') }}</a>
    </div>

    <section class="panel mb-3">
        <div class="panel-head">
            <h2>{{ __('errors.demo_read_only.locked_title') }}</h2>
        </div>
        <div class="p-4">
            <p class="mb-3">{{ __('errors.demo_read_only.locked_body') }}</p>
            <a class="btn btn-primary" href="{{ route('admin.home') }}">{{ __('errors.demo_read_only.workspace') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route('front.homepage') }}">{{ __('errors.demo_read_only.back_home') }}</a>
        </div>
    </section>
@endsection
