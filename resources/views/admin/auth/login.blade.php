<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Learning Academy Admin</title>
    <meta name="description" content="Sign in to the Learning Academy admin console to keep the catalogue current and answer enrolment requests.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="{{ asset('admin/css/admin.css') }}" rel="stylesheet">
    <link href="{{ asset('admin/css/login.css') }}" rel="stylesheet">
</head>

<body class="admin-body login-body">

<main class="login-shell">
    <section class="login-brand-panel">
        <a class="admin-brand login-brand" href="{{ route('front.homepage') }}">
            <span class="brand-mark">E</span>
            <span class="brand-text">
                <strong>Etrain</strong>
                <span>Learning Academy</span>
            </span>
        </a>

        <div class="login-brand-copy">
            <p class="login-eyebrow">Admin console</p>
            <h1>The whole academy, from one dashboard.</h1>
            <p>Sign in to keep the catalogue current and to answer the enrolment requests waiting for approval.</p>
        </div>

        <ul class="login-points">
            <li>Approve or reject student course requests</li>
            <li>Manage categories, trainers and courses</li>
        </ul>

        <p class="login-brand-foot"><a href="{{ route('front.homepage') }}">Back to the site</a></p>
    </section>

    <section class="login-form-panel">
        <div class="login-card">
            <h2>Admin sign in</h2>
            <p class="login-sub">Use the admin account for this dashboard.</p>

            @if ($errors->any())
                <p class="login-alert" role="alert">Please check the fields marked in red.</p>
            @endif

            <form method="post" action="{{ route('admin.doLogin') }}">
                @csrf

                <div class="login-field">
                    <label for="email">Email address <span class="req" aria-hidden="true">*</span></label>
                    <input type="email" name="email" placeholder="name@example.com" id="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           autocomplete="username" required autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p class="field-error" id="email-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="login-field">
                    <label for="password">Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="password-wrap">
                        <input type="password" name="password" placeholder="Your password" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="password-toggle" data-toggle-password="password"
                                aria-pressed="false" aria-label="Show password" title="Show password">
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
                        <p class="field-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="login-submit">Sign in</button>
            </form>

            <p class="login-alt">Looking for the student area? <a href="{{ route('student.login') }}">Student login</a></p>
        </div>
    </section>
</main>

<script>
    document.querySelectorAll('.password-toggle').forEach(function (toggle) {
        var input = document.getElementById(toggle.getAttribute('data-toggle-password'));

        if (!input) {
            return;
        }

        toggle.addEventListener('click', function () {
            var revealed = input.type === 'text';

            input.type = revealed ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', revealed ? 'false' : 'true');
            toggle.setAttribute('aria-label', revealed ? 'Show password' : 'Hide password');
            toggle.setAttribute('title', revealed ? 'Show password' : 'Hide password');
            input.focus();
        });
    });
</script>

</body>

</html>
