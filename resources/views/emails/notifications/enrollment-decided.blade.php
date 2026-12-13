@extends('emails.layout')

@section('title'){{ __('emails.titles.decision') }}@endsection
@section('heading'){{ __('emails.titles.decision') }}@endsection
@section('reason'){{ __('emails.reason.decision') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    @if($approved)
        <p style="margin: 0 0 16px;">{{ __('emails.decision.approved_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.decision.approved_after') }}</p>
    @else
        <p style="margin: 0 0 16px;">{{ __('emails.decision.rejected_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.decision.rejected_after') }}</p>
        @if($reasonLabel !== null)
            <p style="margin: 0 0 16px;">{{ __('emails.decision.reason', ['reason' => $reasonLabel]) }}</p>
        @endif
    @endif

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
@endsection
