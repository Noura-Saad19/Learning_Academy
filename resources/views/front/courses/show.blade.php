
@extends('front.layout')

@section('title', $course->name)

@section('meta_description', $course->name.' with '.$course->Trainer->name.' at Learning Academy. '.\Illuminate\Support\Str::limit((string) $course->small_desc, 140))

@section('styles')
    <style>
        /* the theme's own .form-contact .form-control border is as specific as
           Bootstrap's .form-control.is-invalid and loads later, so a field the
           server refused needs this to show the red edge */
        .form-contact .form-control.is-invalid {
            border-color: #dc3545;
        }

        /* the reviews, once the academy has published them */
        .course_reviews_area {
            background: #f9f9ff;
        }

        /* the theme centres the short line under a heading inside a narrow
           centred column; here the heading starts the reviews, so the line
           sits under its first letter */
        .course_reviews_area .section_tittle {
            margin-bottom: 50px;
        }

        .course_reviews_area .section_tittle h2:after {
            left: 0;
            right: auto;
            margin: 0;
        }

        .course_reviews_summary {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .course_reviews_stars,
        .trainer-rating-stars {
            color: #f5a623;
            letter-spacing: 2px;
        }

        .course_reviews_count {
            margin: 0;
            color: #5f5f74;
        }

        .course_reviews_list {
            margin: 0;
            padding: 0;
        }

        .course_review {
            border-top: 1px solid #e6e6f2;
            padding: 22px 0;
        }

        .course_review:first-child {
            border-top: 0;
            padding-top: 0;
        }

        .course_review_head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
        }

        .course_review_author {
            font-weight: 600;
        }

        .course_review_date {
            color: #8a8a9e;
            font-size: 14px;
        }

        .course_review_body {
            margin: 6px 0 0;
            white-space: pre-line;
        }

        .course_reviews_empty {
            border: 1px dashed #e0e0ef;
            background: #fff;
            padding: 30px;
            border-radius: 6px;
        }

        .trainer-rating {
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            font-size: 14px;
        }

        .trainer-rating-value {
            font-weight: 600;
        }

        .trainer-rating-count,
        .trainer-rating-none {
            color: #8a8a9e;
        }
    </style>
@endsection

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => 'Course Details',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Courses', 'url' => route('front.homepage').'#courses'],
            ['label' => $course->Category->name, 'url' => route('front.category', $course->Category->id)],
            ['label' => $course->name],
        ],
    ])

    <!--================ Start Course Details Area =================-->
    <section class="course_details_area section_padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 course_details_left">
                    <div class="main_image">
                        <img class="img-fluid w-75" src="{{asset('/uploads/Courses/'.$course->img)}}" alt="">
                    </div>
                    <div class="content_wrapper pt-5">
                       {!!  $course->desc !!}
                    </div>
                </div>


                <div class="col-lg-4 right-contents">
                    <div class="sidebar_top">
                        <ul>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>Trainer’s Name</p>
                                    <span class="color">{{$course->Trainer->name}}</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>Taught in</p>
                                    <span class="color">{{$course->languageLabel()}}</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>{{ __('reviews.trainer_rating') }}</p>
                                    <span class="color">@include('front.courses.partials.trainer-rating', ['summary' => $trainerRatings[$course->trainer_id] ?? null])</span>
                                </a>
                            </li>
                            <li>
                                <a class="justify-content-between d-flex" href="#">
                                    <p>Course Fee </p>
                                    <span>{{$course->formatted_price}}</span>
                                </a>
                            </li>

                        </ul>
                    </div>


                    <div class="my-5">

                        {{-- posted without leaving the page (public/front/js/form-ajax.js);
                             without JavaScript the same form posts and comes back with each
                             error under its own field --}}
                        <form class="form-contact pt-5 contact_form" action="{{route('front.message.enroll')}}" method="post" id="contactForm" novalidate="novalidate"
                              data-ajax-form data-ajax-notice="enroll-notice" data-ajax-reset
                              data-msg-failed="The request didn&#39;t go through. Try again.">
                            @csrf
                            {{-- the time this page was rendered, sealed: the form is
                                 refused when it comes back too soon, or without one
                                 (see App\Support\FormFillTime) --}}
                            <input type="hidden" name="form_token" value="{{$form_token}}">
                            {{-- a field no visitor can see. A person leaves it empty;
                                 a script that fills it is answered, and nothing is
                                 saved. --}}
                            <div class="d-none" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" name="website" id="website" tabindex="-1"
                                       autocomplete="off" value="">
                            </div>
                            <p class="small text-muted">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>
                            <div class="row">
                                <input type="hidden" name="course_id" value="{{ $course->id}}">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="name">Your name <span class="text-muted">(optional)</span></label>
                                        <input class="form-control @error('name') is-invalid @enderror" name="name" id="name" type="text"
                                               value="{{old('name')}}" maxlength="191" autocomplete="name"
                                               aria-describedby="name-error">
                                        <div class="invalid-feedback d-block" id="name-error" data-error-for="name">@error('name'){{$message}}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control @error('email') is-invalid @enderror" name="email" id="email" type="email"
                                               value="{{old('email')}}" maxlength="191" autocomplete="email"
                                               aria-required="true" required aria-describedby="email-error">
                                        <div class="invalid-feedback d-block" id="email-error" data-error-for="email">@error('email'){{$message}}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="speciality">Speciality <span class="text-muted">(optional)</span></label>
                                        <input class="form-control @error('speciality') is-invalid @enderror" name="speciality" id="speciality" type="text"
                                               value="{{old('speciality')}}" maxlength="191" aria-describedby="speciality-error">
                                        <div class="invalid-feedback d-block" id="speciality-error" data-error-for="speciality">@error('speciality'){{$message}}@enderror</div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <button type="submit" class="button button-contactForm btn_1">Enroll</button>
                            </div>
                        </form>
                        <p id="enroll-notice" class="mb-0" role="status" aria-live="polite"></p>

                        {{-- without JavaScript the form comes back as a page, so the
                             answer has to be on the page --}}
                        @if(session('status'))
                            <p class="alert alert-success mt-3" role="status">{{session('status')}}</p>
                        @endif
                        @include('front.inc.errors')
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--================ End Course Details Area =================-->

    <!--================ Start Course Reviews Area =================-->
    <section class="course_reviews_area section_padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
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
                        <div class="course_reviews_summary">
                            <span class="course_reviews_stars" aria-hidden="true">{{ \App\Models\Review::starsFor($courseRating['average']) }}</span>
                            <p class="course_reviews_count">
                                {{ __('reviews.average_out_of_five', ['average' => number_format($courseRating['average'], 1)]) }}
                                &middot;
                                {{ trans_choice('reviews.review_count', $courseRating['count'], ['count' => $courseRating['count']]) }}
                            </p>
                        </div>

                        <ul class="course_reviews_list list-unstyled">
                            @foreach (($reviews ?? []) as $review)
                                <li class="course_review">
                                    <div class="course_review_head">
                                        <span class="course_review_author">{{ $review->student->name }}</span>
                                        <span class="course_review_date">{{ $review->created_at->format('d M Y') }}</span>
                                    </div>
                                    <span class="course_reviews_stars" aria-label="{{ __('reviews.rating_label_of_five', ['rating' => $review->rating]) }}">
                                        <span aria-hidden="true">{{ $review->stars }}</span>
                                    </span>
                                    <p class="course_review_body">{{ $review->body }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <!--================ End Course Reviews Area =================-->

@endsection
