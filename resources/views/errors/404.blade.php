@extends('front.layout')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('errors.not_found.title'),
        'crumbs' => [
            ['label' => __('errors.not_found.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('errors.not_found.crumb_current')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_tittle">
                        <p>404</p>
                        <h2>{{ __('errors.not_found.heading') }}</h2>
                    </div>
                    <p class="mb-4">{{ __('errors.not_found.body') }}</p>
                    <a class="btn_1" href="{{route('front.homepage')}}">{{ __('errors.not_found.back_home') }}</a>
                    <a class="btn_1 ml-2" href="{{route('front.homepage').'#courses'}}">{{ __('errors.not_found.browse') }}</a>
                    <p class="mt-4"><a href="{{route('front.contact')}}">{{ __('errors.not_found.tell_us') }}</a></p>
                </div>
            </div>
        </div>
    </section>

@endsection
