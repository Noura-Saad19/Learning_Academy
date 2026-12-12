
@extends('front.layout')
@section('content')
    <!-- breadcrumb start-->
    <section class="breadcrumb breadcrumb_bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb_iner text-center">
                        <div class="breadcrumb_iner_item">
                            <h2>Course Details</h2>
                            <p>Homepage<span>/</span>Courses<span>/</span>{{$course->Category->name}}<span>/</span>{{$course->name}}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- breadcrumb start-->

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
                                    <p>Course Fee </p>
                                    <span>${{$course->price}}</span>
                                </a>
                            </li>

                        </ul>
                    </div>


                    <div class="my-5">

                        @include('front.inc.errors')

                        {{-- posted without leaving the page (public/front/js/form-ajax.js) --}}
                        <form class="form-contact pt-5 contact_form" action="{{route('front.message.enroll')}}" method="post" id="contactForm" novalidate="novalidate"
                              data-ajax-form data-ajax-notice="enroll-notice" data-ajax-reset
                              data-msg-failed="The request didn&#39;t go through. Try again.">
                            @csrf
                            <div class="row">
                                <input type="hidden" name="course_id" value="{{ $course->id}}">
                                <div class="col-12">
                                    <div class="form-group">
                                        <input class="form-control" name="name" id="name" type="text" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter your name'" placeholder = 'Enter your name'>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <input class="form-control" name="email" id="email" type="email" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter email address'" placeholder = 'Enter email address'>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <input class="form-control" name="speciality" id="speciality" type="text" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter Speciality'" placeholder = 'Enter Speciality'>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <button type="submit" class="button button-contactForm btn_1">Enroll</button>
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
