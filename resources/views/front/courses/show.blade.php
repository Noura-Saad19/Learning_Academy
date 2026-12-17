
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

        /* The course details and the reviews are two sections of one page, and
           the theme's .section_padding gave each of them a full 8.75rem top and
           bottom: where they meet that stacked into 17.5rem of empty white
           between the course and its reviews. The details keep their space
           above, the reviews their space below, and the join between them is
           one gap rather than two. */
        .course_details_area.section_padding {
            padding-bottom: 0;
        }

        .course_reviews_area.section_padding {
            padding-top: 4.5rem;
        }

        /* The syllabus list on the public page: numbered, readable, and the one
           lesson a visitor can open is the only row that looks clickable. */
        .course-lesson-list {
            list-style: none;
            counter-reset: lesson;
            padding: 0;
            margin: 0 0 1rem;
        }

        .course-lesson {
            counter-increment: lesson;
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: .5rem 1rem;
            padding: .6rem 0;
            border-bottom: 1px solid #eceff3;
        }

        .course-lesson:last-child {
            border-bottom: 0;
        }

        .course-lesson::before {
            content: counter(lesson);
            flex: 0 0 1.75rem;
            height: 1.75rem;
            line-height: 1.75rem;
            text-align: center;
            border-radius: 50%;
            background: #f1f4f9;
            color: #33475b;
            font-size: .8125rem;
            font-weight: 600;
        }

        .course-lesson-title {
            flex: 1 1 auto;
        }

        .course-lesson--preview .course-lesson-title {
            font-weight: 600;
        }

        .course-lesson-open {
            flex: 0 0 auto;
            font-size: .875rem;
            font-weight: 600;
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
                        {{-- The description is the trainer's own text, not markup:
                             it is escaped, and the line breaks they typed are kept.
                             Printed raw it ran in every visitor's browser, the
                             admin's included, which is how a <script> in a course
                             description became a script on this page. --}}
                        {!! nl2br(e($course->desc)) !!}
                    </div>

                    {{-- What the course covers: every lesson on the course, in
                         the order it is taught, so a visitor can see what they
                         are being asked to pay for before they sign up. The
                         titles are the syllabus; the content behind them stays
                         behind the enrolment check, and only the lesson the
                         trainer marked as a taster links anywhere. --}}
                    <div class="content_wrapper pt-4">
                        <h4>{{ __('front.course.lessons_heading') }}</h4>
                        @if($lessonCount > 0)
                            <p class="mb-3">{{ trans_choice('front.course.lessons_count', $lessonCount, ['count' => $lessonCount]) }}</p>
                            <ol class="course-lesson-list">
                                @foreach($courseLessons as $lesson)
                                    @php($isPreview = $lesson->visibility === \App\Models\Lesson::VISIBILITY_PREVIEW)
                                    <li class="course-lesson{{ $isPreview ? ' course-lesson--preview' : '' }}">
                                        <span class="course-lesson-title"><bdi>{{ $lesson->title }}</bdi></span>
                                        @if($isPreview)
                                            <a class="course-lesson-open" href="{{ route('student.lessons.show', $lesson->id) }}">{{ __('front.course.lesson_preview_link') }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                            <p class="form-hint mb-0">{{ __('front.course.lessons_locked_note') }}</p>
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
                                        @if(session('enrollment_submitted') === 'sent')
                                            {{ __('messages.front.enroll_thanks', ['course' => $course->displayName()]) }}
                                        @elseif(session('enrollment_submitted') === 'deferred')
                                            {{ __('messages.front.enroll_thanks_copy_pending', ['course' => $course->displayName()]) }}
                                        @else
                                            {{ __('messages.front.enroll_thanks_no_copy', ['course' => $course->displayName()]) }}
                                        @endif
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
