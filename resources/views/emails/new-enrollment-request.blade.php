<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('emails.titles.new_request') }}</title>
</head>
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
    @if ($payment)
        {{-- What the money side of this request looks like right now: the academy
             reads it beside the request, without opening the student's page. --}}
        <li>{{ __('emails.new_request.payment', ['state' => $payment->stateLabel()]) }}</li>
        <li>{{ __('emails.new_request.payment_amount', ['amount' => $payment->formattedAmount()]) }}</li>
    @endif
</ul>

<p>{{ __('emails.new_request.action') }}</p>
</body>
</html>
