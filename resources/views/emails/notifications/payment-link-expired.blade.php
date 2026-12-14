@extends('emails.layout')

@section('title'){{ __('emails.titles.payment_link_expired') }}@endsection
@section('reason'){{ __('emails.reason.payment_link_expired') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $readerName]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.payment_link_expired.intro') }}</p>

    <p style="margin: 0 0 16px; font-size: 14px; color: #666666;">{{ __('emails.payment_link_expired.amount', ['amount' => $payment->formattedAmount()]) }}</p>

    <p style="margin: 0;">{{ __('emails.payment_link_expired.next') }}</p>
@endsection
