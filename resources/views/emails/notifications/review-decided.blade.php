<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.review') }}</title>
</head>
{{-- Tahoma carries Arabic on every mail client; Cairo is not installed there. --}}
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $review->student->name]) }}</p>

@if($published)
    <p>{{ __('emails.review.published_before') }} <strong>{{ $course->name }}</strong> {{ __('emails.review.published_after') }}</p>
    <p>{{ __('emails.review.published_next') }}</p>
@else
    <p>{{ __('emails.review.rejected_before') }} <strong>{{ $course->name }}</strong> {{ __('emails.review.rejected_after') }}</p>
    <p>{{ __('emails.review.rejected_next') }}</p>
@endif

<p>{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
</body>
</html>
