@extends('emails.layout')

@section('title'){{ __('emails.titles.place_offered') }}@endsection
@section('heading'){{ __('emails.titles.place_offered') }}@endsection
@section('reason'){{ __('emails.reason.place_offered') }}@endsection

@section('content')
    <p style="margin: 0 0 16px;">{{ __('emails.greeting', ['name' => $student->name]) }}</p>

    <p style="margin: 0 0 16px;">{{ __('emails.place_offered.intro_before') }} <strong style="color: #0c2e60;">{{ $course->name }}</strong>{{ __('emails.place_offered.intro_after') }}</p>

    {{-- The deadline is the point of the message, so it is set apart instead of
         being one clause in a sentence: the reader is deciding whether they can
         still take the place. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin: 0 0 18px; border-collapse: collapse; background-color: #f9f9ff; border: 1px solid #edeff2;">
        <tr>
            <td style="padding: 12px 16px; font-size: 14px; color: #666666; text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">{{ __('emails.place_offered.deadline_label') }}</td>
            <td style="padding: 12px 16px; font-size: 15px; font-weight: bold; color: #0c2e60; text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};">{{ $deadline->translatedFormat('j F Y, H:i') }}</td>
        </tr>
    </table>

    <p style="margin: 0 0 16px;">{{ __('emails.place_offered.next') }}</p>

    @include('emails.partials.button', [
        'url' => route('student.enrollments'),
        'label' => __('emails.place_offered.button'),
    ])

    <p style="margin: 0 0 16px; font-size: 13px; color: #555555;">{{ __('emails.place_offered.lifetime', ['hours' => \App\Support\WaitingListRules::offerHours()]) }}</p>

    <p style="margin: 24px 0 0;">{{ __('emails.thanks') }}<br>{{ \App\Support\Academy::mailFromName() }}</p>
@endsection
