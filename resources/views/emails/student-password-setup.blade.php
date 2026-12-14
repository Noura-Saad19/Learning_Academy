@extends('emails.layout')

@section('title'){{ __('emails.set_password.title') }}@endsection
@section('heading'){{ __('emails.set_password.title') }}@endsection
@section('reason'){{ __('emails.reason.reset_password') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.set_password.intro') }}</p>

    @include('emails.partials.button', [
        'url' => $url,
        'label' => __('emails.set_password.button'),
    ])

    <p style="margin: 0 0 16px;">{{ __('emails.set_password.lifetime', ['hours' => intdiv(\App\Mail\StudentPasswordSetup::LINK_LIFETIME_MINUTES, 60)]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.set_password.ignore') }}</p>

    <p style="margin: 24px 0 0;">{{ __('emails.set_password.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
@endsection
