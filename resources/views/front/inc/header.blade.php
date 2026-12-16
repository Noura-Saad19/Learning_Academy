<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    @php
        // The academy's name is what a visitor reads in the tab and in a search
        // result, so it carries the title; the theme's name does not appear.
        // The name itself is the one the dashboard edits, not a string here.
        $academyName = \App\Support\Academy::name();
        $pageName = trim($__env->yieldContent('title'));
        $pageDescription = trim($__env->yieldContent('meta_description'));
    @endphp
    <title>{{ $pageName !== '' ? $pageName.' · '.$academyName : $academyName }}</title>
    <meta name="description" content="{{ $pageDescription !== '' ? $pageDescription : __('front.meta.home', ['academy' => $academyName]) }}">
    {{-- The tab icon: the uploaded favicon, else the uploaded logo, else the
         file the project ships. One place decides (App\Support\Branding), so
         the tab, the dashboard and the trainer workspace cannot disagree. --}}
    <link rel="icon" href="{{ \App\Support\Branding::iconUrl() }}">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/bootstrap.min.css')}}">
    <!-- animate CSS -->
    <link rel="stylesheet"  href="{{\App\Support\Asset::url('front/css/animate.css')}}">
    <!-- owl carousel CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/owl.carousel.min.css')}}">
    <!-- themify CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/themify-icons.css')}}">
    <!-- flaticon CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/flaticon.css')}}">
    <!-- font awesome CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/magnific-popup.css')}}">
    <!-- swiper CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/slick.css')}}">
    <!-- style CSS -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/style.css')}}">
    <!-- public header nav states -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/site-header.css')}}">
    <!-- phone-width fixes for the tables the template never styled -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/site-responsive.css')}}">
    <!-- course and trainer reviews -->
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/reviews.css')}}">

    {{-- Arabic: the theme is written for a left-to-right page, so rtl.css
         mirrors its own rules and rtl-overrides.css covers the Bootstrap parts
         the mirror cannot reach. The Arabic face is served from this site. --}}
    @if(app()->getLocale() === 'ar')
        <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/rtl.css')}}">
        <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/rtl-overrides.css')}}">
        <link rel="stylesheet" href="{{\App\Support\Asset::url('css/arabic-font.css')}}">
    @endif
    <link rel="stylesheet" href="{{\App\Support\Asset::url('css/language-switcher.css')}}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/table-components.css') }}">
    {{-- The page a student pays on. --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/payments.css') }}">
    {{-- One height, radius and label size for every search and filter bar. --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/filter-bar.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/modal-footer.css') }}">
    {{-- The student's bell and the notifications page. --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/notifications.css') }}">
    {{-- The browser's own file field, given the app's look. --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/file-input.css') }}">

    @yield('styles')

</head>

{{-- The words the live list update writes into its status line
     (public/js/list-search.js), so a page that answers a search in place
     speaks the language the page is in. --}}
<body data-list-loading="{{ __('common.list.loading') }}"
      data-list-updated="{{ __('common.list.updated') }}"
      data-list-failed="{{ __('common.list.failed') }}">
<!--::header part start::-->
<header class="main_menu @if(Route::currentRouteName()=='front.homepage') home_menu  @else single_page_menu @endif ">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-12">
                <nav class="navbar navbar-expand-lg navbar-light" aria-label="{{ __('front.nav.main') }}">
                    {{-- The academy's own mark once one has been uploaded, and
                         until then the name itself stands as the mark: the
                         theme's wordmark is never shown as the academy's. --}}
                    <a class="navbar-brand" href="{{route('front.homepage')}}">
                        @if ($set->hasOwnLogo())
                            <img src="{{asset('/uploads/settings/'.$set->logo)}}" alt="{{ $academyName }}">
                        @else
                            <span class="brand-monogram" aria-hidden="true">{{ \App\Support\Academy::initials(1) }}</span>
                        @endif
                        <span class="brand-academy">{{ $academyName }}</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse"
                            data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                            aria-expanded="false" aria-label="{{ __('front.nav.toggle') }}">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse main-menu-item justify-content-end"
                         id="navbarSupportedContent">
                        @php
                            $currentRoute = Route::currentRouteName();
                            $coursesRoutes = ['front.courses.category', 'front.show'];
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
                                        <a class="dropdown-item" href="{{route('front.courses.category',$cat->id)}}">{{$cat->displayName()}}</a>
                                    @endforeach
                                </div>
                            </li>
                            <li class="nav-item @if($currentRoute == 'front.contact') active @endif">
                                <a class="nav-link" href="{{route('front.contact')}}" @if($currentRoute == 'front.contact') aria-current="page" @endif>{{ __('front.nav.contact') }}</a>
                            </li>
                            {{-- One "Login" item, with the three areas behind it. Each
                                 entry opens that area's own sign-in page, so a visitor
                                 does not have to know an address to find the door. --}}
                            <li class="nav-item dropdown @if(in_array($currentRoute, ['student.enrollments', 'student.login', 'trainer.login', 'admin.login'])) active @endif">
                                @if(auth()->guard('student')->check())
                                    <a class="nav-link" href="{{route('student.enrollments')}}" @if($currentRoute == 'student.enrollments') aria-current="page" @endif>{{ __('front.nav.my_enrollments') }}</a>
                                @else
                                    <a class="nav-link dropdown-toggle" href="#" id="navbarLoginDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        {{ __('front.nav.login') }}
                                    </a>
                                    <div class="dropdown-menu" aria-labelledby="navbarLoginDropdown">
                                        <a class="dropdown-item" href="{{route('student.login')}}">{{ __('front.nav.login_student') }}</a>
                                        <a class="dropdown-item" href="{{route('trainer.login')}}">{{ __('front.nav.login_trainer') }}</a>
                                        <a class="dropdown-item" href="{{route('admin.login')}}">{{ __('front.nav.login_admin') }}</a>
                                    </div>
                                @endif
                            </li>
                            @if(auth()->guard('student')->check())
                                {{-- the student's own account: name, address and password --}}
                                <li class="nav-item @if($currentRoute == 'student.profile.edit') active @endif">
                                    <a class="nav-link" href="{{route('student.profile.edit')}}" @if($currentRoute == 'student.profile.edit') aria-current="page" @endif>{{ __('front.nav.my_profile') }}</a>
                                </li>
                                {{-- the certificates a finished course earns --}}
                                <li class="nav-item @if(in_array($currentRoute, ['student.certificates.index', 'student.certificates.show'])) active @endif">
                                    <a class="nav-link" href="{{route('student.certificates.index')}}" @if($currentRoute == 'student.certificates.index') aria-current="page" @endif>{{ __('certificates.nav') }}</a>
                                </li>
                                {{-- a POST, not a link: another page cannot sign a student out with an image tag --}}
                                <li class="nav-item">
                                    <form method="post" action="{{route('student.logout')}}" class="m-0">
                                        @csrf
                                        <button type="submit" class="nav-link nav-link-button">{{ __('student.enrollments.log_out') }}</button>
                                    </form>
                                </li>
                            @endif

                            <li class="nav-item">
                                @include('partials.language-switcher')
                            </li>

                        </ul>
                    </div>

                    {{-- The bell sits outside the collapsing menu: on a phone the
                         menu is closed, so a bell inside it is invisible until the
                         menu is opened, and a student with a new notice has no way
                         to see it. Here it is in the bar at every width; CSS puts
                         it before the toggle on a phone and at the end of the row
                         on a wide screen. --}}
                    @if(auth()->guard('student')->check())
                        <div class="header-bell">
                            @include('partials.notification-bell', ['guard' => 'student', 'route' => 'student.notifications.index', 'feed' => 'student.notifications.feed'])
                        </div>
                    @endif
                </nav>
            </div>
        </div>
    </div>
</header>
