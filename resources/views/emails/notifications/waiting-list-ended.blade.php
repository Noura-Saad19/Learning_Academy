@extends('emails.layout')

@section('title'){{ __('emails.titles.waiting_list_ended') }}@endsection
@section('heading'){{ __('emails.titles.waiting_list_ended') }}@endsection
@section('reason'){{ __('emails.reason.waiting_list_ended') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    @if($lapsed)
        <p style="margin: 0 0 16px;">{{ __('emails.waiting_list_ended.lapsed_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.waiting_list_ended.lapsed_after') }}</p>
        <p style="margin: 0 0 16px;">{{ __('emails.waiting_list_ended.lapsed_next') }}</p>
    @else
        <p style="margin: 0 0 16px;">{{ __('emails.waiting_list_ended.removed_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.waiting_list_ended.removed_after') }}</p>
        <p style="margin: 0 0 16px;">{{ __('emails.waiting_list_ended.removed_next') }}</p>
    @endif

    @unless($course->isArchived())
        @include('emails.partials.button', [
            'url' => route('front.show', [$course->category_id, $course->id]),
            'label' => __('emails.waiting_list_ended.button'),
        ])
    @endunless

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
@endsection
