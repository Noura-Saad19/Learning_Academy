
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
    </style>
@endsection

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => __('front.course.heading'),
        'crumbs' => [
            ['label' => __('front.course.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('front.course.crumb_courses'), 'url' => route('front.homepage').'#courses'],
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
                            <li>
                                <a class="justify-content-between d-flex" href="#">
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
                                        {{-- no capacity set: the course takes everyone, so there is no number to show --}}
                                        <span class="text-muted">&mdash;</span>
                                    @else
                                        @php($placesLeft = max(0, $course->capacity - $course->approved_count))
                                        <span>{{ $placesLeft === 0 ? __('common.course_full') : trans_choice('common.places_left', $placesLeft, ['count' => $placesLeft]) }}</span>
                                    @endif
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
                              data-msg-failed="{{ __('front.course.request_failed') }}">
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
                            <p class="small text-muted">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>
                            <div class="row">
                                <input type="hidden" name="course_id" value="{{ $course->id}}">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="name">{{ __('front.course.your_name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control @error('name') is-invalid @enderror" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" type="text"
                                               value="{{old('name')}}" maxlength="191" autocomplete="name"
                                               aria-required="true" required aria-describedby="name-error">
                                        <div class="invalid-feedback d-block" id="name-error" data-error-for="name">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="email">{{ __('front.course.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control @error('email') is-invalid @enderror" name="email" id="email" placeholder="{{ __('placeholders.email') }}" type="email"
                                               value="{{old('email')}}" maxlength="191" autocomplete="email"
                                               aria-required="true" required aria-describedby="email-error">
                                        <div class="invalid-feedback d-block" id="email-error" data-error-for="email">@error('email'){{ implode(' ', $errors->get('email')) }}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="speciality">{{ __('front.course.speciality') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                                        <input class="form-control @error('speciality') is-invalid @enderror" name="speciality" id="speciality" placeholder="{{ __('placeholders.speciality_student') }}" type="text"
                                               value="{{old('speciality')}}" maxlength="191" aria-describedby="speciality-error">
                                        <div class="invalid-feedback d-block" id="speciality-error" data-error-for="speciality">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <button type="submit" class="button button-contactForm btn_1">{{ __('front.course.enroll') }}</button>
                            </div>
                        </form>
                        <p id="enroll-notice" class="mb-0" role="status" aria-live="polite"></p>

                        {{-- without JavaScript the form comes back as a page, so the
                             answer has to be on the page --}}
                        @if(session('status'))
                            <p class="alert alert-success mt-3" role="status">{{session('status')}}</p>
                        @endif
                        @include('front.inc.errors', ['inline' => ['name','email','speciality']])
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
