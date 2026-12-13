<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.decision') }}</title>
</head>
{{-- Tahoma carries Arabic on every mail client; Cairo is not installed there. --}}
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

@if($status === 'approve')
    <p>{{ __('emails.decision.approved_before') }} <strong>{{$course->name}}</strong> {{ __('emails.decision.approved_after') }}</p>
@else
    <p>{{ __('emails.decision.rejected_before') }} <strong>{{$course->name}}</strong> {{ __('emails.decision.rejected_after') }}</p>
    @php($reasonLabel = \App\Models\RejectionReason::labelFor($reasonEn, $reasonAr, $reason))
    @if($reasonLabel !== null)
        {{-- The reason the admin or the trainer gave, in the reader's language. --}}
        <p>{{ __('emails.decision.reason', ['reason' => $reasonLabel]) }}</p>
    @endif
@endif

<p>{{ __('emails.thanks') }}<br>{{config('mail.from.name')}}</p>
</body>
</html>
