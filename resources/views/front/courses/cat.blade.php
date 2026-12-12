
@extends('front.layout')

@section('styles')
    {{-- custom.js turns every select into a nice-select box, and this is the
         stylesheet that plugin needs to draw it as one closed box. --}}
    <link rel="stylesheet" href="{{asset('front/css/nice-select.css')}}">
@endsection

@section('content')


    <!-- breadcrumb start-->
    <section class="breadcrumb breadcrumb_bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb_iner text-center">
                        <div class="breadcrumb_iner_item">
                            <h2>Our Courses</h2>
                            <p>Homepage<span>/</span>Courses<span>/</span>{{$Categories->name}}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- breadcrumb start-->

    <!--::review_part start::-->
    <section class="special_cource padding_top pb-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-5 ">
                    <div class="section_tittle text-center">
                        <p>popular courses</p>
                        <h2>Special Courses</h2>
                    </div>
                </div>
            </div>
            <form method="get" action="{{route('front.category', $Categories->id)}}" class="row mb-5">
                <div class="col-lg-4 mb-2">
                    <input class="form-control" type="text" name="q" value="{{$q}}" maxlength="100"
                           placeholder="Search by course name">
                </div>
                <div class="col-lg-3 mb-2">
                    <div class="form-select">
                        <select name="category_id">
                            @foreach($Category as $cat)
                                <option value="{{$cat->id}}" @if($cat->id == $Categories->id) selected @endif>{{$cat->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-lg-3 mb-2">
                    <div class="form-select">
                        <select name="trainer_id">
                            <option value="">All trainers</option>
                            @foreach($Trainers as $trainer)
                                <option value="{{$trainer->id}}" @if((string) $trainer->id === (string) $trainer_id) selected @endif>{{$trainer->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-lg-2 mb-2">
                    <button type="submit" class="btn_1 w-100">Search</button>
                </div>
                @if($q !== '' || $trainer_id)
                    <div class="col-12">
                        <a href="{{route('front.category', $Categories->id)}}">Clear filters</a>
                    </div>
                @endif
            </form>

            <div class="row">

                @if($Courses->isEmpty())
                    <div class="col-12">
                        <p class="text-center">No course matches these filters yet.</p>
                    </div>
                @endif

                @foreach($Courses as $c)
                    <div class="col-sm-6 col-lg-4 mb-5">
                        <div class="single_special_cource">
                            <img src="{{asset('/uploads/Courses/'.$c->img)}}" class="special_img" alt="">
                            <div class="special_cource_text">
                                <a href="{{ route('front.category' ,  $c->Category->id)  }}" class="btn_4">{{$c->Category->name}}</a>
                                <h4>${{$c->price}}</h4>
                                <a href="{{ route('front.show' ,  [$c->Category->id,$c->id])  }}"><h3>{{$c->name}}</h3></a>
                                <p>{{$c->small_desc}}</p>
                                <div class="author_info">
                                    <div class="author_img">
                                        <img src="{{asset('uploads/trainers/'. $c->Trainer->img)}}" alt="">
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

{{--                <div>--}}
{{--                <div class="d-flex justify-content-center">--}}
{{--                    {{ $Courses->links() }}--}}
{{--                </div>--}}
{{--                </div>--}}
            </div>
        </div>
    </section>
    <!--::blog_part end::-->

@endsection
