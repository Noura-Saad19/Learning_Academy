@extends('trainer.layout')
@section('title', 'Enrollment request')
@php($when = \Illuminate\Support\Carbon::parse($request->created_at))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard', $back) }}#requests">{{ __('trainer.request.back') }}</a>
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.request.eyebrow') }}</p>
            <h1><bdi>{{ $request->student_name }}</bdi></h1>
            <p><bdi>{{ $request->course_name }}</bdi></p>
        </div>
        <span class="pill pill-light">{{ __('trainer.request.status_'.$request->status) }}</span>
    </section>
    <div class="profile-grid">
        <section class="card settings" aria-labelledby="details-heading">
            <h2 id="details-heading">{{ __('trainer.request.details') }}</h2>
            <dl class="detail-list">
                <div>
                    <dt>{{ __('trainer.request.student') }}</dt>
                    <dd><bdi>{{ $request->student_name }}</bdi></dd>
                </div>
                <div>
                    <dt>{{ __('trainer.request.email') }}</dt>
                    <dd><a href="mailto:{{ $request->student_email }}"><bdi>{{ $request->student_email }}</bdi></a></dd>
                </div>
                <div>
                    <dt>{{ __('trainer.request.course') }}</dt>
                    <dd><bdi>{{ $request->course_name }}</bdi></dd>
                </div>
                <div>
                    <dt>{{ __('trainer.request.requested') }}</dt>
                    <dd><time datetime="{{ $when->toIso8601String() }}">{{ $when->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}</time></dd>
                </div>
            </dl>
        </section>
        <section class="card settings" aria-labelledby="decide-heading">
            @if($request->status === 'pending')
                <h2 id="decide-heading">{{ __('trainer.request.decide') }}</h2>
                <p class="muted">{{ __('trainer.request.decide_hint') }}</p>
                <form method="post" action="{{ route('trainer.requests.decide', [$request->course_id, $request->student_id]) }}" class="detail-actions">
                    @csrf
                    {{-- Answering here returns to the page of the queue this came from. --}}
                    @foreach($back as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <div class="decision-actions">
                        <button class="button button-outline" type="submit" name="decision" value="reject">{{ __('trainer.action.reject') }}</button>
                        <button class="button button-primary" type="submit" name="decision" value="approve">{{ __('trainer.action.approve') }}</button>
                    </div>
                </form>
            @else
                <h2 id="decide-heading">{{ __('trainer.request.status_'.$request->status) }}</h2>
                <p class="muted">{{ __('trainer.request.answered') }}</p>
            @endif
        </section>
    </div>
@endsection
