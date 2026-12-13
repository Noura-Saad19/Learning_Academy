@include('front.inc.header')

@if(request()->routeIs('student.*') && auth()->guard('student')->check() && !auth()->guard('student')->user()->hasVerifiedEmail())
    <div class="container mt-3">
        <div class="alert alert-warning mb-0">
            {{ __('messages.student.verify_to_request') }}
            <a href="{{ route('student.verification.notice') }}">{{ __('student.verify.title') }}</a>
        </div>
    </div>
@endif

@yield('content')

@include('front.inc.footer')
