<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>{{ __('front.title') }}</title>
    <link rel="icon"  href="{{asset('/uploads/settings/'.$set->favicon)}}">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{asset('front/css/bootstrap.min.css')}}">
    <!-- animate CSS -->
    <link rel="stylesheet"  href="{{asset('front/css/animate.css')}}">
    <!-- owl carousel CSS -->
    <link rel="stylesheet" href="{{asset('front/css/owl.carousel.min.css')}}">
    <!-- themify CSS -->
    <link rel="stylesheet" href="{{asset('front/css/themify-icons.css')}}">
    <!-- flaticon CSS -->
    <link rel="stylesheet" href="{{asset('front/css/flaticon.css')}}">
    <!-- font awesome CSS -->
    <link rel="stylesheet" href="{{asset('front/css/magnific-popup.css')}}">
    <!-- swiper CSS -->
    <link rel="stylesheet" href="{{asset('front/css/slick.css')}}">
    <!-- style CSS -->
    <link rel="stylesheet" href="{{asset('front/css/style.css')}}">
    <!-- public header nav states -->
    <link rel="stylesheet" href="{{asset('front/css/site-header.css')}}">

    {{-- Arabic: the theme is written for a left-to-right page, so rtl.css
         mirrors its own rules and rtl-overrides.css covers the Bootstrap parts
         the mirror cannot reach. The Arabic face is served from this site. --}}
    @if(app()->getLocale() === 'ar')
        <link rel="stylesheet" href="{{asset('front/css/rtl.css')}}">
        <link rel="stylesheet" href="{{asset('front/css/rtl-overrides.css')}}">
        <link rel="stylesheet" href="{{asset('css/arabic-font.css')}}">
    @endif
    <link rel="stylesheet" href="{{asset('css/language-switcher.css')}}">

    @yield('styles')

</head>

<body>
<!--::header part start::-->
<header class="main_menu @if(Route::currentRouteName()=='front.homepage') home_menu  @else single_page_menu @endif ">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-12">
                <nav class="navbar navbar-expand-lg navbar-light" aria-label="{{ __('front.nav.main') }}">
                    <a class="navbar-brand" href="{{route('front.homepage')}}"> <img src="{{asset('/uploads/settings/'.$set->logo)}}" alt="logo"> </a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse"
                            data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                            aria-expanded="false" aria-label="{{ __('front.nav.toggle') }}">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse main-menu-item justify-content-end"
                         id="navbarSupportedContent">
                        @php
                            $currentRoute = Route::currentRouteName();
                            $coursesRoutes = ['front.category', 'front.show'];
                        @endphp
                        <ul class="navbar-nav align-items-center">
                            <li class="nav-item @if($currentRoute == 'front.homepage') active @endif">
                                <a class="nav-link" href="{{route('front.homepage')}}" @if($currentRoute == 'front.homepage') aria-current="page" @endif>{{ __('front.nav.home') }}</a>
                            </li>

                            <li class="nav-item dropdown @if(in_array($currentRoute, $coursesRoutes)) active @endif">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    {{ __('front.nav.courses') }}
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    @foreach($Category as $cat)
                                        <a class="dropdown-item" href="{{route('front.category',$cat->id)}}">{{$cat->name}}</a>
                                    @endforeach
                                </div>
                            </li>
                            <li class="nav-item @if($currentRoute == 'front.contact') active @endif">
                                <a class="nav-link" href="{{route('front.contact')}}" @if($currentRoute == 'front.contact') aria-current="page" @endif>{{ __('front.nav.contact') }}</a>
                            </li>
                            <li class="nav-item @if(in_array($currentRoute, ['student.enrollments', 'student.login'])) active @endif">
                                @if(auth()->guard('student')->check())
                                    <a class="nav-link" href="{{route('student.enrollments')}}" @if($currentRoute == 'student.enrollments') aria-current="page" @endif>{{ __('front.nav.my_enrollments') }}</a>
                                @else
                                    <a class="nav-link" href="{{route('student.login')}}" @if($currentRoute == 'student.login') aria-current="page" @endif>{{ __('front.nav.student_login') }}</a>
                                @endif
                            </li>

                            <li class="nav-item">
                                @include('partials.language-switcher')
                            </li>

                        </ul>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
