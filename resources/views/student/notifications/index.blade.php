@extends('front.layout')

@section('title', __('notifications.page.title'))

@section('meta_description', __('notifications.page.meta_description'))

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('notifications.page.title'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('notifications.page.title')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <h3>{{ __('notifications.page.title') }}</h3>
            <p>{{ __('notifications.page.intro') }}</p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @include('notifications.list')
        </div>
    </section>

@endsection
