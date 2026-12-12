<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.reset_password.title') }}</title>
</head>
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

<p>{{ __('emails.reset_password.intro') }}</p>

<p>
    <a href="{{$url}}" style="display: inline-block; padding: 10px 18px; background: #ff663b; color: #fff; text-decoration: none;">
        {{ __('emails.reset_password.button') }}
    </a>
</p>

<p>{{ __('emails.reset_password.fallback') }}</p>
<p style="word-break: break-all;">{{$url}}</p>

<p>{{ __('emails.reset_password.lifetime', ['hours' => intdiv(\App\Mail\StudentResetPassword::LINK_LIFETIME_MINUTES, 60)]) }}</p>

<p>{{ __('emails.reset_password.ignore') }}</p>

<p>{{ __('emails.reset_password.thanks') }}<br>{{config('mail.from.name') ?: __('front.brand_academy')}}</p>
</body>
</html>
