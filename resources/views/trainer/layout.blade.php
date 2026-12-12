<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | Learning Academy</title>
    <link rel="stylesheet" href="{{ asset('trainer-assets/workspace.css') }}">
</head>
<body>
<a class="skip-link" href="#main">{{ __('trainer.layout.skip') }}</a>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand" href="{{ route(isset($trainer) ? 'trainer.dashboard' : 'trainer.login') }}">
            <span class="brand-mark" aria-hidden="true">LA</span>
            <span>Learning Academy <small>{{ __('trainer.layout.title') }}</small></span>
        </a>
        @isset($trainer)
            <nav aria-label="Trainer workspace">
                <a href="{{ route('trainer.dashboard') }}" @if(request()->routeIs('trainer.dashboard', 'trainer.courses.*')) aria-current="page" @endif>{{ __('trainer.nav.overview') }}</a>
                <a href="{{ route('trainer.profile.edit') }}" @if(request()->routeIs('trainer.profile.*')) aria-current="page" @endif>{{ __('trainer.nav.profile') }}</a>
                <form method="post" action="{{ route('trainer.logout') }}">
                    @csrf
                    <button class="button button-quiet" type="submit">{{ __('trainer.nav.sign_out') }}</button>
                </form>
            </nav>
        @endisset
    </div>
</header>
<main class="shell main @yield('main-class')" id="main">
    @include('trainer.partials.status')
    @yield('content')
</main>
<footer class="shell footer">Learning Academy <span>{{ __('trainer.layout.title') }}</span></footer>
</body>
</html>
