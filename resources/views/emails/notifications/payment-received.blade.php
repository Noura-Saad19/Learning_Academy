@extends('emails.layout')

@section('title'){{ $forAdmin ? __('emails.titles.payment_received_admin') : __('emails.titles.payment_received') }}@endsection
@section('reason'){{ $forAdmin ? __('emails.reason.payment_received_admin') : __('emails.reason.payment_received') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $readerName]) }}</p>

    <p style="margin: 0 0 16px;">{{ $forAdmin ? __('emails.payment_received.admin_intro') : __('emails.payment_received.student_intro') }}</p>

    {{-- The amount on its own line, the way the fee is shown elsewhere: it is a
         fact about the money, not part of a sentence. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin: 0 0 18px; border-collapse: collapse; background-color: #f9f9ff; border: 1px solid #edeff2;">
        <tr>
            <td style="padding: 12px 16px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.payment_received.amount', ['amount' => $payment->formattedAmount()]) }}</td>
        </tr>
        <tr>
            <td style="padding: 0 16px 12px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.payment_received.course', ['name' => $courseName]) }}</td>
        </tr>
        @if($forAdmin)
            <tr>
                <td style="padding: 0 16px 12px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.payment_received.student', ['name' => $payment->studentName()]) }}</td>
            </tr>
        @endif
        @if($payment->paid_at)
            <tr>
                <td style="padding: 0 16px 12px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.payment_received.paid_at', ['date' => $payment->paidAtLabel()]) }}</td>
            </tr>
        @endif
    </table>

    <p style="margin: 0;">{{ $forAdmin ? __('emails.payment_received.admin_next') : __('emails.payment_received.student_next') }}</p>
@endsection
