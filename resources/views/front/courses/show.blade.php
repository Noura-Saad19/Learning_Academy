
@extends('front.layout')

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
                                    <p>{{ __('front.course.fee') }}</p>
                                    <span>${{$course->price}}</span>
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
                            <p class="small text-muted">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>
                            <div class="row">
                                <input type="hidden" name="course_id" value="{{ $course->id}}">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="name">{{ __('front.course.your_name') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                                        <input class="form-control @error('name') is-invalid @enderror" name="name" id="name" type="text"
                                               value="{{old('name')}}" maxlength="191" autocomplete="name"
                                               aria-describedby="name-error">
                                        <div class="invalid-feedback d-block" id="name-error" data-error-for="name">@error('name'){{$message}}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="email">{{ __('front.course.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control @error('email') is-invalid @enderror" name="email" id="email" type="email"
                                               value="{{old('email')}}" maxlength="191" autocomplete="email"
                                               aria-required="true" required aria-describedby="email-error">
                                        <div class="invalid-feedback d-block" id="email-error" data-error-for="email">@error('email'){{$message}}@enderror</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="speciality">{{ __('front.course.speciality') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                                        <input class="form-control @error('speciality') is-invalid @enderror" name="speciality" id="speciality" type="text"
                                               value="{{old('speciality')}}" maxlength="191" aria-describedby="speciality-error">
                                        <div class="invalid-feedback d-block" id="speciality-error" data-error-for="speciality">@error('speciality'){{$message}}@enderror</div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <button type="submit" class="button button-contactForm btn_1">{{ __('front.course.enroll') }}</button>
                            </div>
                        </form>
                        <p id="enroll-notice" class="mb-0" role="status" aria-live="polite"></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--================ End Course Details Area =================-->


@endsection
