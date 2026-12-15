{{--
    The page breadcrumb.
    Path: resources/views/front/inc/breadcrumb.blade.php

    Every front-end page used to carry its own copy of this block, with the
    trail written as one line of plain text: nothing to click, and no way for
    a screen reader to tell which part was the current page. This is that
    block once. A page passes its heading and its trail, in order.

    The last crumb is the current page: it is never a link and it carries
    aria-current="page". Any other crumb is a link when it has a 'url', and
    plain text when the site has no page for it - a link to nowhere would be
    worse than a word.

    @include('front.inc.breadcrumb', [
        'heading' => 'Course Details',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Courses', 'url' => route('front.homepage').'#courses'],
            ['label' => $course->Category->displayName(), 'url' => route('front.courses.category', $course->Category->id)],
            ['label' => $course->displayName()],
        ],
    ])
--}}
@php
    $crumbs = $crumbs ?? [];

    // A page whose breadcrumb heading is the page's own heading asks for an h1;
    // everywhere else the trail keeps the h2 it has always been, so a page that
    // already carries its own h1 (the home page, the category listing) does not
    // end up with two.
    $headingLevel = (int) ($level ?? 2);
@endphp

<section class="breadcrumb breadcrumb_bg">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="breadcrumb_iner text-center">
                    <div class="breadcrumb_iner_item">
                        <h{{ $headingLevel }}>{{ $heading ?? '' }}</h{{ $headingLevel }}>
                        <p class="breadcrumb-trail">
                            @foreach($crumbs as $crumb)
                                @if(!$loop->first)<span class="breadcrumb-sep" aria-hidden="true">/</span>@endif
                                @if($loop->last)
                                    <span aria-current="page">{{ $crumb['label'] }}</span>
                                @elseif(!empty($crumb['url']))
                                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                                @else
                                    {{ $crumb['label'] }}
                                @endif
                            @endforeach
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
