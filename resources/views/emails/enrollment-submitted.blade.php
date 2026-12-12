<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.submitted') }}</title>
</head>
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

<p>{{ __('emails.submitted.received_before') }} <strong>{{$course->name}}</strong>{{ __('emails.submitted.received_after') }}</p>

<p>{{ __('emails.submitted.next') }}</p>

<p>{{ __('emails.submitted.fee_label') }} {{$course->formatted_price}}</p>

<p>{{ __('emails.thanks') }}<br>{{config('mail.from.name')}}</p>
</body>
</html>
