@extends('emails.layout')

@section('title'){{ __('emails.subjects.course_answer', ['course' => $course->name]) }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('notifications.course_question_answered.mail_line', ['course' => $course->name]) }}</p>

    <p dir="auto" style="margin: 0; padding: 12px 14px; border-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: 3px solid #c9a227; background: #fbf7ea;">{{ (string) optional($question->answer)->body }}</p>
@endsection
