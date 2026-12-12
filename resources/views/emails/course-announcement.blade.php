<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.course_message') }}</title>
</head>
{{-- Tahoma carries Arabic on every mail client; Cairo is not installed there. --}}
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

{{-- The trainer's own words: escaped, and their line breaks kept. --}}
<p>{!! nl2br(e($announcementBody)) !!}</p>

<p>{{ __('emails.course_message.course', ['course' => $course->name]) }}</p>

<p>{{ __('emails.thanks') }}<br>{{config('mail.from.name')}}</p>
</body>
</html>
