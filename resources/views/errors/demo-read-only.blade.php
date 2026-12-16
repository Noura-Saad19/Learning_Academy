@extends('front.layout')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('errors.demo_read_only.heading'),
        'crumbs' => [
            ['label' => __('errors.demo_read_only.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('errors.demo_read_only.crumb_current')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_tittle">
                        <p>403</p>
                        <h2>{{ __('errors.demo_read_only.heading') }}</h2>
                    </div>
                    <p class="mb-4">{{ __('errors.demo_read_only.body') }}</p>
                    @if (auth('student')->check())
                        <a class="btn_1" href="{{ route('student.enrollments') }}">{{ __('errors.demo_read_only.workspace') }}</a>
                        <a class="btn_1 ml-2" href="{{ route('front.homepage') }}">{{ __('errors.demo_read_only.back_home') }}</a>
                    @else
                        <a class="btn_1" href="{{ route('front.homepage') }}">{{ __('errors.demo_read_only.back_home') }}</a>
                        <a class="btn_1 ml-2" href="{{ route('front.homepage').'#courses' }}">{{ __('errors.demo_read_only.browse') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

@endsection
