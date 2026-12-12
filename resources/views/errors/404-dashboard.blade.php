<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('errors.dashboard_not_found.title') }}</title>
    <style>
        body { font-family: Tahoma, Arial, Helvetica, sans-serif; background: #f4f6fb; color: #222; margin: 0; }
        .box { max-width: 560px; margin: 12vh auto; background: #fff; border-radius: 8px; padding: 40px;
               box-shadow: 0 10px 30px rgba(0, 0, 0, .06); text-align: center; }
        h1 { font-size: 22px; margin: 0 0 12px; }
        p { line-height: 1.6; color: #555; }
        a.button { display: inline-block; margin-top: 18px; padding: 10px 20px; background: #ff663b;
                   color: #fff; text-decoration: none; border-radius: 4px; }
        a.secondary { display: inline-block; margin-top: 18px; margin-inline-start: 12px; color: #ff663b; }
    </style>
</head>
<body>
<div class="box">
    <h1>{{ __('errors.dashboard_not_found.heading') }}</h1>
    <p>{{ __('errors.dashboard_not_found.body') }}</p>
    <a class="button" href="{{route('admin.home')}}">{{ __('errors.dashboard_not_found.back_dashboard') }}</a>
    <a class="secondary" href="{{route('front.homepage')}}">{{ __('errors.dashboard_not_found.go_site') }}</a>
</div>
</body>
</html>
