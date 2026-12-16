<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('demo.title') }}</title>
    <style>
        body{margin:0;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f4f6fb;color:#1d2433}
        .wrap{max-width:640px;margin:8vh auto;background:#fff;border-radius:14px;padding:36px 32px;box-shadow:0 10px 30px rgba(20,30,60,.08)}
        h1{margin:0 0 8px;font-size:26px}
        p{line-height:1.6;color:#4a5568;margin:0 0 22px}
        .roles{display:flex;flex-direction:column;gap:12px}
        button{width:100%;padding:14px 18px;border:0;border-radius:10px;font-size:16px;cursor:pointer;background:#e8543f;color:#fff}
        button.secondary{background:#eef1f7;color:#1d2433}
        small{display:block;margin-top:18px;color:#7a869a}
        form{margin:0}
    </style>
</head>
<body>
<div class="wrap">
    <h1>{{ __('demo.title') }}</h1>
    <p>{{ __('demo.intro') }}</p>
    <div class="roles">
        @foreach($accounts as $role => $account)
            <form method="post" action="{{ route('demo.login', $role) }}">
                @csrf
                <button type="submit" @if($loop->first) @else class="secondary" @endif>
                    {{ __('demo.signInAs', ['role' => __('demo.role'.ucfirst($role))]) }}
                </button>
            </form>
        @endforeach
    </div>
    <small>{{ __('demo.note') }}</small>
</div>
</body>
</html>
