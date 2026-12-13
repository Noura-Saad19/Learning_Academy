@extends('emails.layout')

@section('title'){{ __('emails.titles.payment_failed') }}@endsection
@section('reason'){{ __('emails.reason.payment_failed') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $readerName]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.payment_failed.intro') }}</p>

    <p style="margin: 0 0 16px; font-size: 14px; color: #666666;">{{ __('emails.payment_failed.amount', ['amount' => $payment->formattedAmount()]) }}</p>

    <p style="margin: 0;">{{ __('emails.payment_failed.next') }}</p>
@endsection
