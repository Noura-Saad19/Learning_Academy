{{--
    A certificate on screen, with the code a verifier would type and the two
    things a student wants from this page: the paper as a PDF, and the address
    they can send to whoever asks them to prove it.

    Path: resources/views/student/certificates/show.blade.php
--}}
@extends('front.layout')

@section('title', __('certificates.show.heading'))
@section('meta_description', __('certificates.meta.show', ['course' => $certificate->course_name]))

@section('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/certificates.css') }}">
@endsection

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => __('certificates.show.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => __('certificates.index.heading'), 'url' => route('student.certificates.index')],
            ['label' => $certificate->course_name],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            {{-- A certificate that no longer stands says so before the paper is
                 shown: a student should not print one and find out afterwards. --}}
            @if ($certificate->isWithdrawn())
                <div class="alert alert-warning">
                    {{ __('certificates.show.withdrawn_note', ['date' => $certificate->withdrawn_at->translatedFormat('d F Y')]) }}
                </div>
            @elseif ($certificate->isSuperseded())
                <div class="alert alert-info">
                    {{ __('certificates.show.superseded_note', [
                        'lessons' => $certificate->lessons_count,
                        'now' => $certificate->currentLessonCount(),
                    ]) }}
                </div>
            @elseif ($certificate->courseHasGrown())
                <div class="alert alert-info">
                    {{ __('certificates.show.course_grown_note', [
                        'lessons' => $certificate->lessons_count,
                        'now' => $certificate->currentLessonCount(),
                    ]) }}
                </div>
            @endif

            @php($settings = \App\Support\Academy::settings())

            <div class="certificate-frame">
                @include('certificates.document', [
                    'certificate' => $certificate,
                    'logoSrc' => $settings->hasOwnLogo() ? asset('uploads/settings/'.$settings->logo) : null,
                    'verifyUrl' => route('certificates.verify.code', $certificate->code()),
                ])
            </div>

            <div class="certificate-actions">
                <a class="btn_1" href="{{ route('student.certificates.download', $certificate) }}">
                    {{ __('certificates.show.download') }}
                </a>

                <p class="certificate-code">
                    <span>{{ __('certificates.show.code_label') }}</span>
                    <strong>{{ $certificate->code() }}</strong>
                </p>

                <p class="certificate-verify">
                    {{ __('certificates.show.verify_hint') }}
                    <a href="{{ route('certificates.verify.code', $certificate->code()) }}">
                        {{ __('certificates.show.verify_link') }}
                    </a>
                </p>
            </div>

            <p class="mt-4 mb-0">
                <a href="{{ route('student.certificates.index') }}">{{ __('certificates.show.back') }}</a>
            </p>
        </div>
    </section>
@endsection
