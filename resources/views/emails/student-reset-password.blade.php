@extends('emails.layout')

@section('title'){{ __('emails.reset_password.title') }}@endsection
@section('heading'){{ __('emails.reset_password.title') }}@endsection
@section('reason'){{ __('emails.reason.reset_password') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.reset_password.intro') }}</p>

    @include('emails.partials.button', [
        'url' => $url,
        'label' => __('emails.reset_password.button'),
    ])

    <p style="margin: 0 0 16px;">{{ __('emails.reset_password.lifetime', ['hours' => intdiv(\App\Mail\StudentResetPassword::LINK_LIFETIME_MINUTES, 60)]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.reset_password.ignore') }}</p>

    <p style="margin: 24px 0 0;">{{ __('emails.reset_password.thanks') }}<br>{{ config('mail.from.name') ?: __('front.brand_academy') }}</p>
@endsection
