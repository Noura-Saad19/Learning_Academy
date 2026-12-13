@extends('emails.layout')

@section('title'){{ __('emails.titles.trainer_reset', ['academy' => \App\Support\Academy::mailFromName()]) }}@endsection
@section('heading'){{ __('emails.titles.trainer_reset', ['academy' => \App\Support\Academy::mailFromName()]) }}@endsection
@section('reason'){{ __('emails.reason.trainer_reset') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.trainer_reset.intro') }}</p>

    @include('emails.partials.button', [
        'url' => $url,
        'label' => __('emails.trainer_reset.button'),
    ])

    <p style="margin: 0 0 16px;">{{ __('emails.trainer_reset.lifetime', ['minutes' => $expiresInMinutes]) }}</p>

    <p style="margin: 0;">{{ __('emails.trainer_reset.ignore') }}</p>
@endsection
