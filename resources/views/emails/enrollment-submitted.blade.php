@extends('emails.layout')

@section('title'){{ __('emails.titles.submitted') }}@endsection
@section('heading'){{ __('emails.titles.submitted') }}@endsection
@section('reason'){{ __('emails.reason.submitted') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.submitted.received_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.submitted.received_after') }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.submitted.next') }}</p>

    {{-- The fee on its own line, so it reads as a fact about the course rather than as part of a sentence. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin: 0 0 18px; border-collapse: collapse; background-color: #f9f9ff; border: 1px solid #edeff2;">
        <tr>
            <td style="padding: 12px 16px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.submitted.fee_label') }}</td>
            <td style="padding: 12px 16px; font-size: 15px; font-weight: bold; color: #0c2e60; text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};">{{ $course->formatted_price }}</td>
        </tr>
    </table>

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ config('mail.from.name') }}</p>
@endsection
