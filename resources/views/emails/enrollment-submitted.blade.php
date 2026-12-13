<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.submitted') }}</title>
</head>
<body style="font-family: Tahoma, Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.7;">
<p>{{ __('emails.greeting', ['name' => $student->name]) }}</p>

<p>{{ __('emails.submitted.received_before') }} <strong>{{$course->name}}</strong>{{ __('emails.submitted.received_after') }}</p>

<p>{{ __('emails.submitted.next') }}</p>

@if ($payment)
    {{-- The fee is due from the moment the place is asked for, so the student
         copy carries the amount and the signed link that pays it. --}}
    <p>{{ __('emails.submitted.pay_amount', ['amount' => $payment->formattedAmount()]) }}</p>

    @if ($payment->canBePaid())
        <p>{{ __('emails.submitted.pay_intro') }}</p>

        <p>
            <a href="{{ $payment->payUrl() }}"
               style="display: inline-block; padding: 10px 18px; border-radius: 6px; background: #0c2e60; color: #fff; text-decoration: none; font-weight: bold;">
                {{ __('emails.submitted.pay_button', ['amount' => $payment->formattedAmount()]) }}
            </a>
        </p>

        <p>{{ __('emails.submitted.pay_lifetime', ['hours' => (int) config('services.payments.link_hours')]) }}</p>

        <p style="font-size: 13px; color: #555;">
            {{ __('emails.submitted.pay_note') }}<br>
            <a href="{{ $payment->payUrl() }}">{{ $payment->payUrl() }}</a>
        </p>

        <p style="font-size: 13px; color: #555;">{{ __('emails.submitted.pay_ignore') }}</p>
    @endif
@else
    <p>{{ __('emails.submitted.fee_label') }} {{$course->formatted_price}}</p>
@endif

<p>{{ __('emails.thanks') }}<br>{{config('mail.from.name')}}</p>
</body>
</html>
