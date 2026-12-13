<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.removed') }}</title>
</head>
{{-- Tahoma carries Arabic on every mail client; Cairo is not installed there. --}}
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
@if($forTrainer)
    <p>{{ __('emails.removal.trainer_intro', ['student' => $student->name, 'course' => $course->name]) }}</p>
    @if($removedBy)
        <p>{{ __('emails.removal.by', ['name' => $removedBy]) }}</p>
    @endif
    <p>{{ __('emails.removal.trainer_next') }}</p>
@else
    <p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>
    <p>{{ __('emails.removal.student_intro', ['course' => $course->name]) }}</p>
    @if($removedBy)
        <p>{{ __('emails.removal.by', ['name' => $removedBy]) }}</p>
    @endif
    <p>{{ __('emails.removal.student_next') }}</p>
@endif

<p>{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
</body>
</html>
