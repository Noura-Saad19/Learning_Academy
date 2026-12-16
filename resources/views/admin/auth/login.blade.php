@php
    // The academy's name and the letter that stands for it, from the settings
    // the dashboard edits, so this page carries the same identity as the rest.
    $academyName = \App\Support\Academy::name();
    $brandMark = \App\Support\Academy::initials(1);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.login.title') }} · {{ __('admin.title', ['academy' => $academyName]) }}</title>
    <meta name="description" content="{{ __('admin.login.meta_description', ['academy' => $academyName]) }}">
    {{-- Arabic loads Bootstrap's own right-to-left build, so the grid, the
         utilities and every component mirror together. --}}
    @if(app()->getLocale() === 'ar')
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet"
              integrity="sha384-gXt9imSW0VcJVHezoNQsP+TNrjYXoGcrqBZJpry9zJt8PCQjobwmhMGaDHTASo9N" crossorigin="anonymous">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
              integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="{{ \App\Support\Asset::url('admin/css/admin.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::url('admin/css/login.css') }}" rel="stylesheet">
    @if(app()->getLocale() === 'ar')
        <link href="{{ \App\Support\Asset::url('admin/css/admin-rtl.css') }}" rel="stylesheet">
        <link href="{{ \App\Support\Asset::url('admin/css/login-rtl.css') }}" rel="stylesheet">
        <link href="{{ \App\Support\Asset::url('css/arabic-font.css') }}" rel="stylesheet">
    @endif
    <link href="{{ \App\Support\Asset::url('css/language-switcher.css') }}" rel="stylesheet">
</head>

<body class="admin-body login-body">

<main class="login-shell">
    <section class="login-brand-panel">
        <a class="admin-brand login-brand" href="{{ route('front.homepage') }}">
            <span class="brand-mark">{{ $brandMark }}</span>
            <span class="brand-text">
                <strong>{{ $academyName }}</strong>
                <span>{{ __('common.brand_tagline') }}</span>
            </span>
        </a>

        <div class="login-brand-copy">
            <p class="login-eyebrow">{{ __('admin.login.eyebrow') }}</p>
            <h1>{{ __('admin.login.hero_title') }}</h1>
            <p>{{ __('admin.login.hero_body') }}</p>
        </div>

        <ul class="login-points">
            <li>{{ __('admin.login.point_requests') }}</li>
            <li>{{ __('admin.login.point_catalogue') }}</li>
        </ul>

        <p class="login-brand-foot"><a href="{{ route('front.homepage') }}">{{ __('admin.login.back_to_site') }}</a></p>
    </section>

    <section class="login-form-panel">
        <div class="login-card">
            <div class="auth-language">
                @include('partials.language-switcher')
            </div>

            <h2>{{ __('admin.login.card_title') }}</h2>
            <p class="login-sub">{{ __('admin.login.card_sub') }}</p>

            @if ($errors->any())
                <p class="login-alert" role="alert">{{ __('admin.login.check_fields') }}</p>
            @endif

            <form method="post" action="{{ route('admin.doLogin') }}">
                @csrf

                <div class="login-field">
                    <label for="email">{{ __('admin.login.email') }} <span class="req" aria-hidden="true">*</span></label>
                    <input type="email" name="email" id="email" placeholder="{{ __('placeholders.email') }}" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           autocomplete="username" required autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p class="field-error" id="email-error">{{ implode(' ', $errors->get('email')) }}</p>
                    @enderror
                </div>

                <div class="login-field">
                    <label for="password">{{ __('admin.login.password') }} <span class="req" aria-hidden="true">*</span></label>
                    <div class="password-wrap">
                        <input type="password" name="password" placeholder="{{ __('placeholders.password') }}" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="password-toggle" data-toggle-password="password"
                                aria-pressed="false" aria-label="{{ __('common.show_password') }}" title="{{ __('common.show_password') }}">
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18"/>
                                <path d="M10.6 5.2A11.2 11.2 0 0 1 12 5c6.5 0 10 7 10 7a17.8 17.8 0 0 1-3.4 4.3"/>
                                <path d="M6.6 6.9A17.4 17.4 0 0 0 2 12s3.5 7 10 7a10.7 10.7 0 0 0 4.3-.9"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="field-error" id="password-error">{{ implode(' ', $errors->get('password')) }}</p>
                    @enderror
                </div>

                <button type="submit" class="login-submit">{{ __('admin.login.submit') }}</button>
            </form>

            @if(config('demo.enabled'))
                {{-- The demo way in: one button, and the server signs the account
                     in. Nothing on this page names an address. --}}
                <p class="login-sub">{{ __('demo.heading') }}</p>
                @include('partials.demo-login-form', [
                    'role' => 'admin',
                    'label' => __('demo.admin_button'),
                    'buttonClass' => 'btn btn-outline-primary w-100',
                ])
            @endif

            <p class="login-alt">{{ __('admin.login.student_area') }} <a href="{{ route('student.login') }}">{{ __('admin.login.student_login') }}</a></p>
        </div>
    </section>
</main>

<script>
    var showLabel = @json(__('common.show_password'));
    var hideLabel = @json(__('common.hide_password'));

    document.querySelectorAll('.password-toggle').forEach(function (toggle) {
        var input = document.getElementById(toggle.getAttribute('data-toggle-password'));

        if (!input) {
            return;
        }

        toggle.addEventListener('click', function () {
            var revealed = input.type === 'text';

            input.type = revealed ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', revealed ? 'false' : 'true');
            toggle.setAttribute('aria-label', revealed ? showLabel : hideLabel);
            toggle.setAttribute('title', revealed ? showLabel : hideLabel);
            input.focus();
        });
    });
</script>

</body>

</html>
