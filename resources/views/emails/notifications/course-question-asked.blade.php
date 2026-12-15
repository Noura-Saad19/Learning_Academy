@extends('emails.layout')

@section('title'){{ __('emails.subjects.course_question', ['course' => $course->name]) }}@endsection

@section('content')
    {{-- The sentence and the question are separate lines: the sentence says what
         happened, the box is what the reader has to read. Both are set in the
         academy's own shell, so an Arabic message reads right to left and a
         course named in Latin script lands at the end of the sentence, where the
         Arabic puts it, rather than at its start. --}}
    <p style="margin: 0 0 16px;">{{ __('notifications.course_question_asked.mail_line', ['course' => $course->name]) }}</p>

    <p dir="auto" style="margin: 0; padding: 12px 14px; border-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: 3px solid #c9a227; background: #fbf7ea;">{{ $question->body }}</p>
@endsection
