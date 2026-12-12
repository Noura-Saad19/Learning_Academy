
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


@endsection
