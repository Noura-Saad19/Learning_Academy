@extends('front.layout')

@section('title', 'Courses and trainers')

@section('meta_description', 'Learning Academy in Giza, Egypt: browse our courses by category, meet the trainer behind each one, and request a place on the course you want. The academy answers every request by email.')

{{--@section('styles')--}}
{{--@endsection--}}

@section('content')
@php
    // The banner is content the academy writes in the dashboard, so the words
    // on the page are the ones it wrote. Arabic has its own wording in the
    // language file, because that stored copy exists in one language only.
    $bannerContent = json_decode($banner->content);
    $bannerIsTranslated = \Illuminate\Support\Facades\Lang::has('front.banner.headline', app()->getLocale(), false);
    $heroEyebrow = $bannerIsTranslated ? __('front.banner.eyebrow') : $bannerContent->title;
    $heroHeadline = $bannerIsTranslated ? __('front.banner.headline') : $bannerContent->subtitle;
    $heroDesc = $bannerIsTranslated ? __('front.banner.desc') : $bannerContent->desc;
@endphp
<!-- banner part start-->
<section class="banner_part">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 col-xl-6">
                <div class="banner_text">
                    <div class="banner_text_iner">
                        <h5>{{ $heroEyebrow }}</h5>
                        <h1>{{ $heroHeadline }}</h1>
                        <p>{{ $heroDesc }}</p>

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
                    <h2>{!! __('front.home.steps_title') !!}</h2>
                    <p>{{ __('front.home.steps_intro') }}</p>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part">
                        <span class="single_feature_icon"><i class="ti-layers"></i></span>
                        <h4>{{ __('front.home.step_browse') }}</h4>
                        <p>{{ __('front.home.step_browse_desc') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part">
                        <span class="single_feature_icon"><i class="ti-new-window"></i></span>
                        <h4>{{ __('front.home.step_request') }}</h4>
                        <p>{{ __('front.home.step_request_desc') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="single_feature">
                    <div class="single_feature_part single_feature_part_2">
                        <span class="single_service_icon style_icon"><i class="ti-light-bulb"></i></span>
                        <h4>{{ __('front.home.step_answer') }}</h4>
                        <p>{{ __('front.home.step_answer_desc') }}</p>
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
                    <h4>{{ __('front.home.counter_courses') }}</h4>
                </div>
            </div>
            <div class="col-lg-4 col-sm-6">
                <div class="single_member_counter">
                    <span class="counter">{{$trainers_count}}</span>
                    <h4>{{ __('front.home.counter_trainers') }}</h4>
                </div>
            </div>
            <div class="col-lg-4 col-sm-6">
                <div class="single_member_counter">
                    <span class="counter">{{$students_count}}</span>
                    <h4>{{ __('front.home.counter_students') }}</h4>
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
                    <p>{{ __('front.home.courses_eyebrow') }}</p>
                    <h2>{{ __('front.home.courses_title') }}</h2>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach($courses as $c)
            <div class="col-sm-6 col-lg-4">
                <div class="single_special_cource">
                    <img src="{{asset('/uploads/Courses/'.$c->img)}}" class="special_img" alt="{{$c->name}}">
                    <div class="special_cource_text">
                        @if (auth()->guard('student')->check())
                            <a href="{{ route('front.category', $c->Category->id) }}" class="btn_4">{{$c->Category->name}}</a>
                        @else
                            <span class="btn_4">{{$c->Category->name}}</span>
                        @endif
                        <h4>{{$c->formatted_price}}</h4>
                        <a href="{{ route('front.show' ,  [$c->Category->id,$c->id])  }}"><h3>{{$c->name}}</h3></a>
                        @include('front.courses.partials.course-rating', ['course' => $c, 'summary' => $courseRatings[$c->id] ?? null])
                        <p>{{$c->small_desc}}</p>
                        <div class="author_info">
                            <div class="author_img">
                                <img src="{{asset('uploads/trainers/'. $c->Trainer->img)}}" alt="{{$c->Trainer->name}}">
                                <div class="author_info_text">
                                    <p>{{ __('front.home.conducted_by') }}</p>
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
                    <p>{{ __('front.home.testimonials_eyebrow') }}</p>
                    <h2>{{ __('front.home.testimonials_title') }}</h2>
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
