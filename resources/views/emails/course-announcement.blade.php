@extends('emails.layout')

@section('title'){{ __('emails.titles.course_message') }}@endsection
@section('heading'){{ __('emails.titles.course_message') }}@endsection
@section('reason'){{ __('emails.reason.course_message') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    {{-- The trainer's own words: escaped, and their line breaks kept. --}}
    <p style="margin: 0 0 16px;">{!! nl2br(e($announcementBody)) !!}</p>

    @if ($course)
        <p style="margin: 0 0 16px;">{{ __('emails.course_message.course', ['course' => $course->name]) }}</p>
    @endif

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
@endsection
