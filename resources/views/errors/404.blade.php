@extends('front.layout')

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => 'Page Not Found',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Not found'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_tittle">
                        <p>404</p>
                        <h2>We could not find that page</h2>
                    </div>
                    <p class="mb-4">
                        The link may be out of date, or the course may have been taken down.
                        Everything the academy teaches is one click away.
                    </p>
                    <a class="btn_1" href="{{route('front.homepage')}}">Back to the homepage</a>
                    <a class="btn_1 ml-2" href="{{route('front.homepage').'#courses'}}">Browse the courses</a>
                    <p class="mt-4"><a href="{{route('front.contact')}}">Tell us what you were looking for</a></p>
                </div>
            </div>
        </div>
    </section>

@endsection
