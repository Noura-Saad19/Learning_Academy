@extends('emails.layout')

@section('title'){{ __('emails.titles.review_awaiting') }}@endsection
@section('reason'){{ __('emails.reason.review_awaiting') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $readerName]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.review_awaiting.intro') }}</p>

    @php($bulletSide = app()->getLocale() === 'ar' ? 'padding-right' : 'padding-left')
    <ul style="margin: 0 0 18px; padding: 0; {{ $bulletSide }}: 22px;">
        <li style="margin: 0 0 6px;">{{ __('emails.review_awaiting.student', ['name' => optional($student)->name]) }}</li>
        <li style="margin: 0 0 6px;">{{ __('emails.review_awaiting.email', ['email' => optional($student)->email]) }}</li>
        <li style="margin: 0 0 6px;">{{ __('emails.review_awaiting.course', ['name' => optional($course)->name]) }}</li>
        <li style="margin: 0;">{{ __('emails.review_awaiting.rating', ['rating' => $review->rating]) }}</li>
    </ul>

    {{-- What the student actually wrote: an admin decides on the words, so the
         words are in the message that asks for the decision. --}}
    <p style="margin: 0 0 6px;">{{ __('emails.review_awaiting.body') }}</p>
    <blockquote style="margin: 0 0 18px; padding: 12px 16px; background-color: #f9f9ff; border-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: 3px solid #ff663b; font-size: 15px; line-height: 1.7; color: #333333;">
        {{ $review->body }}
    </blockquote>

    <p style="margin: 0;">{{ __('emails.review_awaiting.action') }}</p>
@endsection
