@extends('trainer.layout')
@section('title', __('notifications.page.title'))
@section('content')
    <section class="hero"><div><p class="eyebrow">{{ __('notifications.page.eyebrow') }}</p><h1>{{ __('notifications.page.title') }}</h1><p>{{ __('notifications.page.intro') }}</p></div></section>
    {{-- The hero above already says what the page is, so the card is labelled for
         a screen reader instead of repeating the heading on the page. --}}
    <section class="card notifications-page-card" aria-label="{{ __('notifications.page.title') }}">
        @include('notifications.list')
    </section>
@endsection
