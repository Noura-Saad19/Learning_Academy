@extends('front.layout')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('errors.upload_too_large.title'),
        'crumbs' => [
            ['label' => __('errors.upload_too_large.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('errors.upload_too_large.crumb_current')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_tittle">
                        <p>413</p>
                        <h2>{{ __('errors.upload_too_large.heading') }}</h2>
                    </div>
                    <p class="mb-4">
                        {{ __('errors.upload_too_large.body', ['ceiling' => $ceiling ?? __('errors.upload_too_large.unknown')]) }}
                    </p>
                    <a class="btn_1" href="{{ url()->previous() }}">{{ __('errors.upload_too_large.back') }}</a>
                    <a class="btn_1 ml-2" href="{{ route('front.homepage') }}">{{ __('errors.upload_too_large.back_home') }}</a>
                </div>
            </div>
        </div>
    </section>

@endsection
