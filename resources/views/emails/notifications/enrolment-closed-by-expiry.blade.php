@extends('emails.layout')

@section('title'){{ __('emails.titles.enrolment_closed_by_expiry') }}@endsection
@section('reason'){{ __('emails.reason.enrolment_closed_by_expiry') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $readerName]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.enrolment_closed_by_expiry.intro', ['course' => $courseName]) }}</p>

    <p style="margin: 0;">{{ __('emails.enrolment_closed_by_expiry.next') }}</p>
@endsection
