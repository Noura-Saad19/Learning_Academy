{{--
    Checking a certificate: the form, and the answer to one code.

    This is the only page on the site that answers a stranger without knowing
    who they are, so it says what the code certifies and nothing about anybody
    else. A wrong code gets the same page with the code echoed back, so trying
    codes one after another learns nothing beyond the last answer.

    Path: resources/views/certificates/verify.blade.php
--}}
@extends('front.layout')

@section('title', __('certificates.verify.heading'))
@section('meta_description', __('certificates.meta.verify'))

@section('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/certificates.css') }}">
@endsection

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => __('certificates.verify.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('certificates.verify.heading')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <p>{{ __('certificates.verify.intro') }}</p>

                    <form class="certificate-verify-form" method="get" action="{{ route('certificates.verify') }}">
                        <label for="certificate-code">{{ __('certificates.verify.label') }}</label>
                        <div class="certificate-verify-row">
                            <input id="certificate-code" name="code" type="text" value="{{ $code }}"
                                   placeholder="{{ __('certificates.verify.placeholder') }}"
                                   maxlength="40" autocomplete="off" spellcheck="false"
                                   dir="ltr" required>
                            <button class="btn_1" type="submit">{{ __('certificates.verify.submit') }}</button>
                        </div>
                    </form>

                    @if ($searched && $certificate === null)
                        <div class="certificate-result certificate-result--none">
                            <h3>{{ __('certificates.verify.not_found_title') }}</h3>
                            <p class="mb-0">{{ __('certificates.verify.not_found_body', ['code' => $code]) }}</p>
                        </div>
                    @elseif ($certificate !== null)
                        @php($state = $certificate->state())
                        <div class="certificate-result certificate-result--{{ $state }}">
                            @if ($state === \App\Models\Certificate::STATE_VALID)
                                <h3>{{ __('certificates.verify.genuine_title') }}</h3>
                                <p>{{ __('certificates.verify.genuine_body', [
                                    'academy' => \App\Support\Academy::name(),
                                    'student' => $certificate->student_name,
                                    'course' => $certificate->course_name,
                                    'date' => $certificate->issued_at->translatedFormat('d F Y'),
                                ]) }}</p>
                            @elseif ($state === \App\Models\Certificate::STATE_WITHDRAWN)
                                <h3>{{ __('certificates.verify.withdrawn_title') }}</h3>
                                <p>{{ __('certificates.verify.withdrawn_body', [
                                    'student' => $certificate->student_name,
                                    'course' => $certificate->course_name,
                                    'date' => $certificate->issued_at->translatedFormat('d F Y'),
                                    'withdrawn' => $certificate->withdrawn_at->translatedFormat('d F Y'),
                                ]) }}</p>
                            @else
                                <h3>{{ __('certificates.verify.superseded_title') }}</h3>
                                <p>{{ __('certificates.verify.superseded_body', [
                                    'student' => $certificate->student_name,
                                    'course' => $certificate->course_name,
                                    'date' => $certificate->issued_at->translatedFormat('d F Y'),
                                    'now' => $certificate->currentLessonCount(),
                                ]) }}</p>
                            @endif

                            {{-- The facts behind the sentence above, so a verifier
                                 can compare them with the paper in their hand. --}}
                            <dl class="certificate-facts">
                                <dt>{{ __('certificates.verify.student') }}</dt>
                                <dd><bdi>{{ $certificate->student_name }}</bdi></dd>

                                <dt>{{ __('certificates.verify.course') }}</dt>
                                <dd><bdi>{{ $certificate->course_name }}</bdi></dd>

                                <dt>{{ __('certificates.verify.academy') }}</dt>
                                <dd><bdi>{{ \App\Support\Academy::name() }}</bdi></dd>

                                <dt>{{ __('certificates.verify.issued') }}</dt>
                                <dd>{{ $certificate->issued_at->translatedFormat('d F Y') }}</dd>

                                <dt>{{ __('certificates.verify.lessons') }}</dt>
                                <dd>{{ $certificate->lessons_count }}</dd>

                                <dt>{{ __('certificates.verify.code') }}</dt>
                                <dd><span dir="ltr">{{ $certificate->code() }}</span></dd>

                                <dt>{{ __('certificates.verify.state') }}</dt>
                                <dd>{{ __('certificates.state.'.$state) }}</dd>
                            </dl>

                            @if ($certificate->courseHasGrown())
                                <p class="certificate-grown mb-0">{{ __('certificates.verify.grown_note', [
                                    'now' => $certificate->currentLessonCount(),
                                    'lessons' => $certificate->lessons_count,
                                ]) }}</p>
                            @endif
                        </div>

                        <p class="mt-3 mb-0">
                            <a href="{{ route('certificates.verify') }}">{{ __('certificates.verify.try_again') }}</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
