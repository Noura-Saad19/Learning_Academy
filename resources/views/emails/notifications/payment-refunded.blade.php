@extends('emails.layout')

@section('content')
    <p>{{ __('emails.refunded.hello', ['name' => $readerName]) }}</p>

    <p>{{ __('emails.refunded.body', [
        'amount' => $refund->formattedAmount(),
        'course' => $refund->course_name,
        'method' => $refund->methodLabel(),
    ]) }}</p>

    <p>{{ __('emails.refunded.document', ['number' => $refund->number]) }}</p>

    <p>{{ __('emails.refunded.closing') }}</p>
@endsection
