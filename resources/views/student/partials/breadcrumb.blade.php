{{--
    The trail of a page inside the student area.
    Path: resources/views/student/partials/breadcrumb.blade.php

    Every student page starts the same way: the homepage, then the student's own
    account page, then the page itself. It is written once so that "Student"
    leads to the account page on every student page instead of being a word with
    nowhere to go, and so the trail speaks the language of the page rather than
    carrying English words on an Arabic site.

    On the account page itself "Student" stays a word: a crumb that points at
    the page you are already on is not a way anywhere.

    The page passes its own heading and the crumbs after "Student"; the first
    two are added here.

    @include('student.partials.breadcrumb', [
        'heading' => __('student.enrollments.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments')],
        ],
    ])
--}}
@php
    $trail = [['label' => __('student.crumb_home'), 'url' => route('front.homepage')]];

    $trail[] = Route::currentRouteName() === 'student.profile.edit'
        ? ['label' => __('student.crumb_student')]
        : ['label' => __('student.crumb_student'), 'url' => route('student.profile.edit')];

    foreach ($crumbs ?? [] as $crumb) {
        $trail[] = $crumb;
    }
@endphp

{{-- The student's pages have no other heading, so the trail's is the page's
     one h1: a screen reader announcing the page gets a title, and the page is
     not a run of sections with nothing at the top. --}}
@include('front.inc.breadcrumb', ['heading' => $heading ?? '', 'crumbs' => $trail, 'level' => 1])
