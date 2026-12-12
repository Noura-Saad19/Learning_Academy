<!doctype html>
<html lang="en">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    @php
        // The academy's name is what a visitor reads in the tab and in a search
        // result, so it carries the title; the theme's name does not appear.
        $pageName = trim($__env->yieldContent('title'));
        $pageDescription = trim($__env->yieldContent('meta_description'));
    @endphp
    <title>{{ $pageName !== '' ? $pageName.' · Learning Academy' : 'Learning Academy' }}</title>
    <meta name="description" content="{{ $pageDescription !== '' ? $pageDescription : 'Learning Academy in Giza, Egypt: browse our courses by category, meet the trainer behind each one, and request a place on the course you want.' }}">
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
    <!-- phone-width fixes for the tables the template never styled -->
    <link rel="stylesheet" href="{{asset('front/css/site-responsive.css')}}">
    <!-- course and trainer reviews -->
    <link rel="stylesheet" href="{{asset('front/css/reviews.css')}}">

    @yield('styles')

</head>

<body>
<!--::header part start::-->
<header class="main_menu @if(Route::currentRouteName()=='front.homepage') home_menu  @else single_page_menu @endif ">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-12">
                <nav class="navbar navbar-expand-lg navbar-light">
                    {{-- the uploaded image is Etrain's mark; the academy's name
                         sits beside it so the two read as one brand --}}
                    <a class="navbar-brand" href="{{route('front.homepage')}}">
                        <img src="{{asset('/uploads/settings/'.$set->logo)}}" alt="Etrain">
                        <span class="brand-academy">Learning Academy</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse"
                            data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                            aria-expanded="false" aria-label="Toggle navigation">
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
                                <a class="nav-link" href="{{route('front.homepage')}}" @if($currentRoute == 'front.homepage') aria-current="page" @endif>Home</a>
                            </li>

                            <li class="nav-item dropdown @if(in_array($currentRoute, $coursesRoutes)) active @endif">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Courses
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    @foreach($Category as $cat)
                                        <a class="dropdown-item" href="{{route('front.category',$cat->id)}}">{{$cat->name}}</a>
                                    @endforeach
                                </div>
                            </li>
                            <li class="nav-item @if($currentRoute == 'front.contact') active @endif">
                                <a class="nav-link" href="{{route('front.contact')}}" @if($currentRoute == 'front.contact') aria-current="page" @endif>Contact</a>
                            </li>
                            <li class="nav-item @if(in_array($currentRoute, ['student.enrollments', 'student.login'])) active @endif">
                                @if(auth()->guard('student')->check())
                                    <a class="nav-link" href="{{route('student.enrollments')}}" @if($currentRoute == 'student.enrollments') aria-current="page" @endif>My Enrollments</a>
                                @else
                                    <a class="nav-link" href="{{route('student.login')}}" @if($currentRoute == 'student.login') aria-current="page" @endif>Student Login</a>
                                @endif
                            </li>
                            @if(auth()->guard('student')->check())
                                {{-- a POST, not a link: another page cannot sign a student out with an image tag --}}
                                <li class="nav-item">
                                    <form method="post" action="{{route('student.logout')}}" class="m-0">
                                        @csrf
                                        <button type="submit" class="nav-link nav-link-button">Log out</button>
                                    </form>
                                </li>
                            @endif

                        </ul>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
