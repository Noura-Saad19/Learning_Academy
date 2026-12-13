@extends('emails.layout')

@section('title'){{ __('emails.titles.new_request') }}@endsection
{{-- No heading here: the first line already says what this is. --}}
@section('reason'){{ __('emails.reason.new_request') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.new_request.intro') }}</p>

    {{-- The facts the admin needs, one line each. The bullets sit on the side
         the message reads from, so an Arabic request does not come out with
         them stranded on the left. --}}
    @php($bulletSide = app()->getLocale() === 'ar' ? 'padding-right' : 'padding-left')
    <ul style="margin: 0 0 18px; padding: 0; {{ $bulletSide }}: 22px;">
        <li style="margin: 0 0 6px;">{{ __('emails.new_request.student', ['name' => $student->name]) }}</li>
        <li style="margin: 0 0 6px;">{{ __('emails.new_request.email', ['email' => $student->email]) }}</li>
        @if($student->speciality)
            <li style="margin: 0 0 6px;">{{ __('emails.new_request.speciality', ['speciality' => $student->speciality]) }}</li>
        @endif
        <li style="margin: 0 0 6px;">{{ __('emails.new_request.course', ['name' => $course->name]) }}</li>
        <li style="margin: 0;">{{ __('emails.new_request.fee_label') }} <strong style="color: #0c2e60;">{{ $course->formatted_price }}</strong></li>
    </ul>

    <p style="margin: 0;">{{ __('emails.new_request.action') }}</p>
@endsection
