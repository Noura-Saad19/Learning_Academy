@extends('front.layout')

@section('title', 'Courses and trainers')

@section('meta_description', 'Learning Academy in Giza, Egypt: browse our courses by category, meet the trainer behind each one, and request a place on the course you want. The academy answers every request by email.')

{{--@section('styles')--}}
{{--@endsection--}}

@section('content')
<!-- banner part start-->
<section class="banner_part">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 col-xl-6">
                <div class="banner_text">
                    <div class="banner_text_iner">
                        <h5>{{ json_decode($banner->content)->title  }}</h5>
                        <h1>{{ json_decode($banner->content)->subtitle  }}</h1>
                        <p>{{ json_decode($banner->content)->desc  }}</p>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- banner part start-->

<!-- feature_part start-->
<section class="feature_part pb-5">
    <div class="container">
        <div class="row">
            <div class="col-sm-6 col-xl-3 align-self-center">
                <div class="single_feature_text ">
                    <h2>How it <br> works</h2>
                    <p>Three steps, and a person at the academy answers every request.</p>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part">
                        <span class="single_feature_icon"><i class="ti-layers"></i></span>
                        <h4>Browse the courses</h4>
                        <p>Each course page shows its category, its trainer and its fee, so
                            you can compare before you ask for a place.</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part">
                        <span class="single_feature_icon"><i class="ti-new-window"></i></span>
                        <h4>Send a request</h4>
                        <p>Give us the email the answer should go to, and optionally your name
                            and speciality. One form, and no account needed.</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part single_feature_part_2">
                        <span class="single_service_icon style_icon"><i class="ti-light-bulb"></i></span>
                        <h4>Get the answer by email</h4>
                        <p>The academy approves or declines each request and emails you either
                            way. Approved means you are enrolled on that course.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- upcoming_event part start-->


<!-- member_counter counter start -->
<section class="member_counter ">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-sm-6">
                <div class="single_member_counter">

                    <span class="counter">{{$courses_count}}</span>
                    <h4>All Courses</h4>
                </div>
            </div>
            <div class="col-lg-4 col-sm-6">
                <div class="single_member_counter">
                    <span class="counter">{{$trainers_count}}</span>
                    <h4> All Trainers</h4>
                </div>
            </div>
            <div class="col-lg-4 col-sm-6">
                <div class="single_member_counter">
                    <span class="counter">{{$students_count}}</span>
                    <h4>Verified Students</h4>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- member_counter counter end -->

<!--::review_part start::-->
<section class="special_cource padding_top" id="courses">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-5">
                <div class="section_tittle text-center">
                    <p>just added</p>
                    <h2>Latest Courses</h2>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach($courses as $c)
            <div class="col-sm-6 col-lg-4">
                <div class="single_special_cource">
                    <img src="{{asset('/uploads/Courses/'.$c->img)}}" class="special_img" alt="{{$c->name}}">
                    <div class="special_cource_text">
                        <a href="{{ route('front.category' ,  $c->Category->id)  }}" class="btn_4">{{$c->Category->name}}</a>
                        <h4>{{$c->formatted_price}}</h4>
                        <a href="{{ route('front.show' ,  [$c->Category->id,$c->id])  }}"><h3>{{$c->name}}</h3></a>
                        @include('front.courses.partials.course-rating', ['course' => $c, 'summary' => $courseRatings[$c->id] ?? null])
                        <p>{{$c->small_desc}}</p>
                        <div class="author_info">
                            <div class="author_img">
                                <img src="{{asset('uploads/trainers/'. $c->Trainer->img)}}" alt="{{$c->Trainer->name}}">
                                <div class="author_info_text">
                                    <p>Conduct by:</p>
                                    <h5>{{$c->Trainer->name}}</h5>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
<!--::blog_part end::-->



<!--::review_part start::-->
{{-- no seeded or real testimonials means no empty carousel under a heading --}}
@if($testmonials->isNotEmpty())
<section class="testimonial_part padding_top pb-5">
    <div class="container-fluid">
        <div class="row justify-content-center  ">
            <div class="col-xl-5">
                <div class="section_tittle text-center">
                    <p>testimonials</p>
                    <h2>Happy Students</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12 ">
                <div class="textimonial_iner owl-carousel">
                    @foreach($testmonials as $t)
                    <div class="testimonial_slider">
                        <div class="row">
                            <div class="col-lg-8 col-xl-4 col-sm-8 align-self-center">
                                <div class="testimonial_slider_text">
                                    <p>{{$t->desc}}</p>
                                    <h4>{{$t->name}}</h4>
                                    @if($t->spec !== null)
                                    <h5> {{$t->spec}}</h5>
                                    @endif
                                </div>
                            </div>
                            <div class="col-lg-4 col-xl-2 col-sm-4">
                                <div class="testimonial_slider_img">
                                    <img src="{{asset('uploads/testmonials/'.$t->img)}}" alt="#">
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</section>
@endif
<!--::blog_part end::-->



@endsection


{{--@section('scripts')--}}
{{--@endsection--}}
