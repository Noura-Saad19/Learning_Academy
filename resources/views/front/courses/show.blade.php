
@extends('front.layout')

@section('title', $course->displayName())

@section('meta_description', __('front.meta.course', [
    'course' => $course->displayName(),
    'trainer' => $course->Trainer->name,
    'academy' => \App\Support\Academy::name(),
    'summary' => \Illuminate\Support\Str::limit((string) $course->small_desc, 140),
]))

@section('styles')
    <style>
        /* the theme's own .form-contact .form-control border is as specific as
           Bootstrap's .form-control.is-invalid and loads later, so a field the
           server refused needs this to show the red edge */
        .form-contact .form-control.is-invalid {
            border-color: #dc3545;
        }
    </style>
@endsection

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => __('front.course.heading'),
        'crumbs' => [
            ['label' => __('front.course.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('front.course.crumb_courses'), 'url' => route('front.homepage').'#courses'],
            ['label' => $course->Category->displayName(), 'url' => route('front.courses.category', $course->Category->id)],
            ['label' => $course->displayName()],
        ],
    ])

    <!--================ Start Course Details Area =================-->
    <section class="course_details_area section_padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 course_details_left">
                    <div class="main_image">
                        <img class="img-fluid w-75" src="{{ $course->imageUrl() }}" alt="">
                    </div>
                    <div class="content_wrapper pt-5">
                       {!!  $course->desc !!}
                    </div>

                    {{-- What the course covers. The count is the number of lessons
                         a student on the course sees; the only titles printed are
                         the ones the trainer marked as a taster, and the content
                         behind them stays behind the enrolment check. --}}
                    <div class="content_wrapper pt-4">
                        <h4>{{ __('front.course.lessons_heading') }}</h4>
                        @if($lessonCount > 0)
                            <p class="mb-2">{{ trans_choice('front.course.lessons_count', $lessonCount, ['count' => $lessonCount]) }}</p>
                            @if($previewLessons->isNotEmpty())
                                {{-- The label carries the count of the tasters, so
                                     it cannot be read as a second count of the
                                     course; the list under it is names only. --}}
                                <p class="mb-1">{{ trans_choice('front.course.lessons_preview_note', $previewLessons->count(), ['count' => $previewLessons->count()]) }}</p>
                                <ul class="preview-lessons mb-0">
                                    @foreach($previewLessons as $title)
                                        <li><bdi>{{ $title }}</bdi></li>
                                    @endforeach
                                </ul>
                            @endif
                        @else
                            <p class="mb-0">{{ __('front.course.lessons_none') }}</p>
                        @endif
                    </div>
                </div>


                <div class="col-lg-4 right-contents">
                    <div class="sidebar_top">
                        <ul>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>{{ __('front.course.trainer_name') }}</p>
                                    <span class="color">{{$course->Trainer->name}}</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>{{ __('front.course.taught_in') }}</p>
                                    <span class="color">{{$course->languageLabel()}}</span>
                                </a>
                            </li>
                            {{-- The course's own rating and the trainer's sit
                                 together, because they answer two different
                                 questions: how this course was received, and how
                                 this person teaches. Both are published reviews
                                 only, and each says so when it has none. --}}
                            <li>
                                <a class="justify-content-between d-flex" href="#reviews">
                                    <p>{{ __('reviews.course_rating') }}</p>
                                    <span class="color">@include('front.courses.partials.trainer-rating', ['summary' => $courseRatings[$course->id] ?? null])</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#reviews">
                                    <p>{{ __('reviews.trainer_rating') }}</p>
                                    <span class="color">@include('front.courses.partials.trainer-rating', ['summary' => $trainerRatings[$course->trainer_id] ?? null])</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>{{ __('front.course.fee') }}</p>
                                    <span>{{$course->formatted_price}}</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>{{ __('front.course.places_left') }}</p>
                                    @if($course->capacity === null)
                                        {{-- no capacity set: the course takes everyone, so the page
                                             says so instead of leaving a bare dash --}}
                                        <span>{{ __('front.course.places_unlimited') }}</span>
                                    @else
                                        {{-- The count is the same question the page asks
                                             before it offers the waiting list: a place held
                                             for somebody is not a place left. --}}
                                        @php($placesLeft = $course->placesLeft())
                                        <span>{{ $placesLeft === 0 ? __('common.course_full') : trans_choice('common.places_left', $placesLeft, ['count' => $placesLeft]) }}</span>
                                    @endif
                                </a>
                            </li>

                        </ul>
                    </div>


                    <div class="my-5">

                        {{-- A place is asked for from a student account, so the
                             academy knows who is asking and where the answer
                             goes. The button is the ask itself: the system never
                             makes it on somebody's behalf. --}}
                        @guest('student')
                            @if($full)
                                {{-- A full course has no place to ask for, so the offer
                                     to a visitor is the waiting list. --}}
                                <p>{{ __('waiting_list.course.guest_body') }}</p>
                                <a href="{{ route('student.register', ['course' => $course->id]) }}" class="button button-contactForm btn_1">{{ __('waiting_list.course.join_guest') }}</a>
                            @else
                                <p>{{ __('front.course.request_needs_account') }}</p>
                                <a href="{{ route('student.register', ['course' => $course->id]) }}" class="button button-contactForm btn_1">{{ __('front.course.register_to_enroll') }}</a>
                            @endif
                            <p class="mt-4 pt-1 mb-0 small">
                                <a href="{{ route('student.login') }}">{{ __('front.course.login_to_enroll') }}</a>
                            </p>
                        @endguest

                        @auth('student')
                            @if($queueEntry !== null && $queueEntry->isLiveOffer())
                                {{-- A place is being held for this student right now: the
                                     one thing on this page that needs an answer, so it
                                     comes before anything else the page could offer. --}}
                                <p class="alert alert-success" role="status">
                                    <strong>{{ __('waiting_list.course.offer_title') }}</strong>
                                    {{ __('waiting_list.course.offer_body', ['deadline' => $queueEntry->offer_expires_at->translatedFormat('j F Y, H:i')]) }}
                                </p>
                                <form method="post" action="{{ route('student.waiting-list.claim', $course->id) }}">
                                    @csrf
                                    <button type="submit" class="button button-contactForm btn_1">{{ __('waiting_list.course.claim') }}</button>
                                </form>
                            @elseif($queueEntry !== null && $queueEntry->isInQueue())
                                {{-- In the queue, no place yet: the page says where they
                                     stand and offers the way out, and nothing else. --}}
                                <p class="alert alert-info" role="status">
                                    <strong>{{ __('waiting_list.course.in_queue_title') }}</strong>
                                    {{ __('waiting_list.course.position', ['position' => $queuePosition]) }}
                                    {{ __('waiting_list.course.joined_on', ['date' => $queueEntry->joined_at->translatedFormat('j F Y')]) }}
                                </p>
                                <form method="post" action="{{ route('student.waiting-list.leave', $course->id) }}">
                                    @csrf
                                    <button type="submit" class="btn_1">{{ __('waiting_list.course.leave') }}</button>
                                </form>
                            @elseif($myRequest === null)
                                @if($full)
                                    {{-- Full: the only way in is the queue, and joining it is
                                         the ask. --}}
                                    <p>{{ __('waiting_list.course.full_body') }}</p>
                                    <form method="post" action="{{ route('student.waiting-list.join', $course->id) }}">
                                        @csrf
                                        <button type="submit" class="button button-contactForm btn_1">{{ __('waiting_list.course.join') }}</button>
                                    </form>
                                @else
                                    <form method="post" action="{{ route('student.enrollments.request', $course->id) }}">
                                        @csrf
                                        <button type="submit" class="button button-contactForm btn_1">{{ __('front.course.request_place') }}</button>
                                    </form>
                                @endif
                            @else
                                {{-- One line for where this course stands, never two.
                                     A request the student has just sent and one
                                     they sent last week are the same fact, so the
                                     page states it once: the page load that
                                     follows the submission carries the flash and
                                     shows the confirmation, and every later visit
                                     shows the standing line. That is also why the
                                     request form above is offered only while there
                                     is nothing on this course yet. --}}
                                <p class="alert {{ session()->has('enrollment_submitted') ? 'alert-success' : 'alert-info' }}" role="status">
                                    @if(session()->has('enrollment_submitted'))
                                        {{ session('enrollment_submitted')
                                            ? __('messages.front.enroll_thanks', ['course' => $course->displayName()])
                                            : __('messages.front.enroll_thanks_no_copy', ['course' => $course->displayName()]) }}
                                    @elseif($myRequest === 'approve')
                                        {{ __('messages.front.already_enrolled', ['course' => $course->displayName()]) }}
                                    @elseif($myRequest === 'reject')
                                        {{ __('messages.front.already_rejected', ['course' => $course->displayName()]) }}
                                    @else
                                        {{ __('messages.front.already_pending', ['course' => $course->displayName()]) }}
                                    @endif
                                </p>
                                {{-- A student the academy has approved is on the
                                     course, and the lessons are on their own page:
                                     the button under that line goes there, not to a
                                     list of requests. Pending and rejected keep the
                                     requests button, and so does the page just after
                                     a request is sent. --}}
                                @if($myRequest === 'approve' && ! session()->has('enrollment_submitted'))
                                    <a href="{{ route('student.courses.show', $course) }}" class="btn_1">{{ __('front.course.go_to_lessons') }}</a>
                                @else
                                    <a href="{{ route('student.enrollments') }}" class="btn_1">{{ __('front.course.my_requests') }}</a>
                                @endif
                            @endif
                        @endauth

                        {{-- without JavaScript the request comes back as a page, so
                             the answer has to be on the page --}}
                        @if(session('status'))
                            <p class="alert alert-success mt-3" role="status">{{session('status')}}</p>
                        @endif
                        @error('enrollment')
                            <p class="alert alert-danger mt-3" role="alert">{{ $message }}</p>
                        @enderror
                        @error('waiting_list')
                            <p class="alert alert-danger mt-3" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--================ End Course Details Area =================-->

    <!--================ Start Course Reviews Area =================-->
    <section class="course_reviews_area section_padding" id="reviews">
        <div class="container">
            <div class="row">
                <div class="col-lg-10">
                    <div class="section_tittle">
                        <p>{{ __('reviews.section_eyebrow') }}</p>
                        <h2>{{ __('reviews.section_heading') }}</h2>
                    </div>

                    @php($courseRating = $courseRatings[$course->id] ?? null)

                    @if ($courseRating === null)
                        <div class="course_reviews_empty">
                            <h4>{{ __('reviews.no_reviews') }}</h4>
                            <p class="mb-0">{{ __('reviews.no_reviews_hint') }}</p>
                        </div>
                    @else
                        <div class="reviews-summary">
                            <span class="reviews-summary-score">{{ number_format($courseRating['average'], 1) }}<span class="reviews-summary-outof">/ 5</span></span>
                            <span class="reviews-summary-meta">
                                <span class="reviews-summary-stars" role="img"
                                      aria-label="{{ __('reviews.average_out_of_five', ['average' => number_format($courseRating['average'], 1)]) }}">
                                    <span aria-hidden="true">{{ \App\Models\Review::starsFor($courseRating['average']) }}</span>
                                </span>
                                <p class="reviews-summary-count">
                                    {{ trans_choice('reviews.review_count', $courseRating['count'], ['count' => $courseRating['count']]) }}
                                </p>
                            </span>
                        </div>

                        <div class="row">
                            @foreach (($reviews ?? []) as $review)
                                <div class="col-md-6 mb-4">
                                    @include('front.courses.partials.review-card', ['review' => $review])
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <!--================ End Course Reviews Area =================-->

@endsection
