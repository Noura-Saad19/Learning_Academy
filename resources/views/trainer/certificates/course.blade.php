{{--
    What one course has handed out: the certificates its students earned by
    finishing every lesson, in the order they were issued.

    There is no button that issues one and no button that withdraws one. A
    trainer reading this is checking a record, not keeping it: the only thing
    that has ever issued a certificate is a student finishing their last lesson,
    and the only thing that withdraws one is that student taking a lesson back.

    Path: resources/views/trainer/certificates/course.blade.php
--}}
@extends('trainer.layout')

@section('title', __('certificates.trainer.meta_title'))

@section('content')
    <a class="back-link" href="{{ route('trainer.courses.show', $course) }}">{{ __('certificates.trainer.back') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('certificates.trainer.meta_title') }}</p>
            <h1><bdi>{{ $course->displayName() }}</bdi></h1>
            <p>{{ __('certificates.trainer.intro') }}</p>
        </div>
        <span class="pill pill-light">{{ __('certificates.trainer.count', ['count' => $certificates->count()]) }}</span>
    </section>

    <div class="section-heading">
        <div><h2 id="certificates-heading">{{ __('certificates.trainer.heading') }}</h2></div>
        <a class="button button-quiet" href="{{ route('trainer.courses.progress', $course) }}">{{ __('trainer.progress.meta_title') }}</a>
    </div>

    <div class="card roster" aria-labelledby="certificates-heading">
        @forelse ($certificates as $certificate)
            <article class="request-row">
                <div class="row-body">
                    <h3><bdi>{{ $certificate->student_name }}</bdi></h3>
                    <p>
                        <time datetime="{{ $certificate->issued_at->toIso8601String() }}">
                            {{ $certificate->issued_at->locale(app()->getLocale())->translatedFormat('j M Y') }}
                        </time>
                        <span class="row-dot" aria-hidden="true">&middot;</span>
                        {{ __('certificates.index.column_lessons') }}: {{ $certificate->lessons_count }}
                        <span class="row-dot" aria-hidden="true">&middot;</span>
                        <span class="certificate-code-inline" dir="ltr">{{ $certificate->code() }}</span>
                    </p>
                </div>
                <div class="row-actions">
                    <span class="pill {{ $certificate->stands() ? '' : 'pill-pending' }}">
                        {{ __('certificates.state.'.$certificate->state()) }}
                    </span>
                    <a class="button button-quiet" href="{{ route('certificates.verify.code', $certificate->code()) }}">
                        {{ __('certificates.trainer.verify') }}
                    </a>
                </div>
            </article>
        @empty
            <div class="empty">
                <h3>{{ __('certificates.trainer.empty') }}</h3>
            </div>
        @endforelse
    </div>
@endsection
