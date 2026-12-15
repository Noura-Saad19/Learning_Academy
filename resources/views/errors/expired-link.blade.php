@extends('front.layout')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('errors.expired_link.title'),
        'crumbs' => [
            ['label' => __('errors.expired_link.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('errors.expired_link.crumb_current')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_tittle">
                        <h2>{{ __('errors.expired_link.heading') }}</h2>
                    </div>
                    <p class="mb-4">{{ __('errors.expired_link.body') }}</p>
                    <a class="btn_1" href="{{ route('front.homepage') }}">{{ __('errors.expired_link.back_home') }}</a>
                </div>
            </div>
        </div>
    </section>

@endsection
