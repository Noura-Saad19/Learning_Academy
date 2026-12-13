<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.new_request') }}</title>
</head>
{{-- Tahoma carries Arabic on every mail client; Cairo is not installed there. --}}
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.new_request.intro') }}</p>

<ul>
    <li>{{ __('emails.new_request.student', ['name' => $student->name]) }}</li>
    <li>{{ __('emails.new_request.email', ['email' => $student->email]) }}</li>
    @if($student->speciality)
        <li>{{ __('emails.new_request.speciality', ['speciality' => $student->speciality]) }}</li>
    @endif
    <li>{{ __('emails.new_request.course', ['name' => $course->name]) }}</li>
    <li>{{ __('emails.new_request.fee_label') }} {{$course->formatted_price}}</li>
</ul>

{{-- The trainer answers from their own workspace, an admin from the request
     queue in the dashboard, so the last line names the page they have. --}}
<p>{{ $forTrainer ? __('emails.new_request.trainer_action') : __('emails.new_request.action') }}</p>
</body>
</html>
