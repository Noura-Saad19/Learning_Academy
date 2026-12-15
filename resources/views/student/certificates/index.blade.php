{{--
    Every certificate this student has been issued, newest first. A course that
    was finished twice (because it grew) shows both rows, so the older code a
    student may already have sent to somebody still means something.

    Path: resources/views/student/certificates/index.blade.php
--}}
@extends('front.layout')

@section('title', __('certificates.index.heading'))
@section('meta_description', __('certificates.meta.index'))

@section('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/certificates.css') }}">
@endsection

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => __('certificates.index.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => __('certificates.index.heading')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <p class="mb-4">{{ __('certificates.index.intro') }}</p>

            @if ($certificates->isEmpty())
                <div class="text-center py-5 px-4" style="border: 1px dashed #e5e5e5; background: #f9f9ff;">
                    <h4>{{ __('certificates.index.empty_title') }}</h4>
                    <p class="mb-0">{{ __('certificates.index.empty_body') }}</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-stack enrollment-table">
                        <thead>
                        <tr>
                            <th scope="col">{{ __('certificates.index.column_course') }}</th>
                            <th scope="col">{{ __('certificates.index.column_issued') }}</th>
                            <th scope="col">{{ __('certificates.index.column_lessons') }}</th>
                            <th scope="col">{{ __('certificates.index.column_code') }}</th>
                            <th scope="col">{{ __('certificates.index.column_state') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('certificates.index.open') }}</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($certificates as $certificate)
                            <tr>
                                <td data-label="{{ __('certificates.index.column_course') }}">
                                    <bdi>{{ $certificate->course_name }}</bdi>
                                </td>
                                <td data-label="{{ __('certificates.index.column_issued') }}">
                                    {{ $certificate->issued_at->translatedFormat('d M Y') }}
                                </td>
                                <td data-label="{{ __('certificates.index.column_lessons') }}">
                                    {{ $certificate->lessons_count }}
                                </td>
                                <td data-label="{{ __('certificates.index.column_code') }}">
                                    <span class="certificate-code-inline">{{ $certificate->code() }}</span>
                                </td>
                                <td data-label="{{ __('certificates.index.column_state') }}">
                                    <span class="academy-status academy-status--{{ $certificate->stands() ? 'approve' : 'pending' }}">
                                        {{ __('certificates.state.'.$certificate->state()) }}
                                    </span>
                                </td>
                                <td data-label="{{ __('certificates.index.open') }}">
                                    <a class="btn_1" href="{{ route('student.certificates.show', $certificate) }}">
                                        {{ __('certificates.index.open') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="mt-4 mb-0">
                <a href="{{ route('student.enrollments') }}">{{ __('certificates.index.view_enrolments') }}</a>
            </p>
        </div>
    </section>
@endsection
