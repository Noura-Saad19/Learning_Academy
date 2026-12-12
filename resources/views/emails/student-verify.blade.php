<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.verify') }}</title>
</head>
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

<p>{{ __('emails.verify.intro') }}</p>

<p>
    <a href="{{$url}}" style="display: inline-block; padding: 10px 18px; background: #ff663b; color: #fff; text-decoration: none;">
        {{ __('emails.verify.button') }}
    </a>
</p>

<p>{{ __('emails.verify.fallback') }}</p>
<p style="word-break: break-all;">{{$url}}</p>

<p>{{ __('emails.verify.lifetime', ['hours' => intdiv(\App\Mail\StudentVerifyEmail::LINK_LIFETIME_MINUTES, 60)]) }}</p>

<p>{{ __('emails.verify.ignore') }}</p>

<p>{{ __('emails.thanks') }}<br>{{config('mail.from.name') ?: 'Learning Academy'}}</p>
</body>
</html>
