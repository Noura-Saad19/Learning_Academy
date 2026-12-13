{{--
    The certificate itself, drawn once and used twice: the student's page shows
    it as it is, and the download turns the same markup into a PDF. Two copies
    would drift, and a certificate that says one thing on screen and another on
    paper is worse than no certificate at all.

    The styling is inline and deliberately plain. The PDF engine reads a small
    subset of CSS (borders, plain boxes, no flexbox and no grid) and it drops
    margins and spacer heights inside a table cell, so the sheet is a bordered
    box whose content is pushed down by padding. public/css/certificates.css
    fits the same sheet to a screen, and the PDF never loads it.

    Path: resources/views/certificates/document.blade.php
--}}
@php
    $academyName = \App\Support\Academy::name();
    $rtl = app()->getLocale() === 'ar';
    $issued = $certificate->issued_at->translatedFormat('d F Y');
@endphp
<style>
    /* A4 landscape is 297 by 210 millimetres, and the PDF leaves eight of them
       as a page margin, so the sheet is sized to fill what is left: a border
       inside that and it still sits on one page. */
    .certificate-sheet {
        width: 277mm;
        height: 190mm;
        border: 2px solid #2f6fd0;
        background: #ffffff;
        color: #1f2430;
        font-family: serif;
        text-align: center;
    }
    /* The words sit a little above the middle of the sheet, which is where a
       certificate puts them. */
    .certificate-inner {
        height: 138mm;
        margin: 6mm;
        padding-top: 30mm;
        border: 1px solid #c9d7ef;
        text-align: center;
    }
    .certificate-logo {
        height: 15mm;
        margin-bottom: 3mm;
    }
    .certificate-academy {
        font-size: 13pt;
        letter-spacing: 1px;
        color: #2f6fd0;
        margin-bottom: 6mm;
    }
    .certificate-title {
        font-size: 28pt;
        color: #12213d;
        margin-bottom: 6mm;
    }
    .certificate-awarded {
        font-size: 10pt;
        color: #5a6478;
        margin-bottom: 2mm;
    }
    .certificate-name {
        font-size: 24pt;
        color: #12213d;
        margin-bottom: 5mm;
    }
    .certificate-body {
        font-size: 12pt;
        margin-bottom: 6mm;
    }
    .certificate-meta {
        font-size: 10pt;
        color: #5a6478;
        margin-bottom: 10mm;
    }
    .certificate-dot {
        padding: 0 2mm;
    }
    .certificate-foot {
        font-size: 9pt;
        color: #5a6478;
        line-height: 2;
    }
    .certificate-foot strong {
        color: #1f2430;
        letter-spacing: 1px;
    }
</style>

<div class="certificate-sheet" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
    <div class="certificate-inner">
        @if (!empty($logoSrc))
            {{-- The academy's own mark, when it has uploaded one. The name below
                 is always there, so a site with no logo still has a letterhead. --}}
            <img class="certificate-logo" src="{{ $logoSrc }}" alt="">
        @endif

        <div class="certificate-academy">{{ $academyName }}</div>

        <div class="certificate-title">{{ __('certificates.document.title') }}</div>
        <div class="certificate-awarded">{{ __('certificates.document.awarded_to') }}</div>
        <div class="certificate-name">{{ $certificate->student_name }}</div>

        {{-- The course title is escaped and then wrapped in its own bold tag: the
             only markup in this sentence is the one added here. --}}
        <div class="certificate-body">
            {!! __('certificates.document.body', ['course' => '<b>'.e($certificate->course_name).'</b>']) !!}
        </div>

        <div class="certificate-meta">
            {{ __('certificates.document.lessons', ['count' => $certificate->lessons_count]) }}
            <span class="certificate-dot">&middot;</span>
            {{ __('certificates.document.issued', ['date' => $issued]) }}
        </div>

        <div class="certificate-foot">
            {{ __('certificates.document.code') }}: <strong>{{ $certificate->code() }}</strong>
            <br>
            {{ __('certificates.document.verify', ['url' => $verifyUrl]) }}
        </div>
    </div>
</div>
