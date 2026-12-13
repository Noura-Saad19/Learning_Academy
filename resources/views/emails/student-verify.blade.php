@extends('emails.layout')

@section('title'){{ __('emails.titles.verify') }}@endsection
@section('heading'){{ __('emails.titles.verify') }}@endsection
@section('reason'){{ __('emails.reason.verify') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.verify.intro') }}</p>

    @include('emails.partials.button', [
        'url' => $url,
        'label' => __('emails.verify.button'),
    ])

    <p style="margin: 0 0 16px;">{{ __('emails.verify.lifetime', ['hours' => intdiv(\App\Mail\StudentVerifyEmail::LINK_LIFETIME_MINUTES, 60)]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.verify.ignore') }}</p>

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ config('mail.from.name') ?: 'Learning Academy' }}</p>
@endsection
