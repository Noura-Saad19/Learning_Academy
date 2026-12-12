
@extends('front.layout')

@section('styles')
    {{-- custom.js turns every select into a nice-select box, and this is the
         stylesheet that plugin needs to draw it as one closed box. --}}
    <link rel="stylesheet" href="{{asset('front/css/nice-select.css')}}">
    <style>
        /* the trainer's rating, from the published reviews of every course
           they teach */
        .trainer-rating {
            display: inline-flex;
            align-items: baseline;
            gap: 5px;
            font-size: 13px;
        }

        .trainer-rating-stars {
            color: #f5a623;
            letter-spacing: 1px;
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
        'heading' => 'Our Courses',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Courses', 'url' => route('front.homepage').'#courses'],
            ['label' => $Categories->name],
        ],
    ])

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
            {{-- sent with fetch and only the results below are replaced
                 (public/front/js/search-ajax.js); without JavaScript the same
                 form still submits and the page comes back as it used to --}}
            <form method="get" action="{{route('front.category', $Categories->id)}}" class="row mb-5"
                  id="course-search-form" data-search-category="{{$Categories->id}}">
                <div class="col-lg-4 mb-2">
                    <input class="form-control" type="text" name="q" id="course-search-input" value="{{$q}}" maxlength="100"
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
                    <button type="submit" class="btn_1 w-100" id="course-search-button">Search</button>
                </div>
                <div class="col-12" id="course-clear-filters" @if($q === '' && !$trainer_id) hidden @endif>
                    <a href="{{route('front.category', $Categories->id)}}">Clear filters</a>
                </div>
            </form>

            {{-- a search that does not go through says so here, politely --}}
            <p id="course-search-notice" class="text-center" role="status" aria-live="polite"
               data-msg-failed="The search didn&#39;t go through. Try again."></p>

            {{-- a search replaces this block and nothing else --}}
            <div class="row" id="course-results"
                 data-search-ajax data-search-form="course-search-form"
                 data-search-input="course-search-input" data-search-button="course-search-button"
                 data-search-notice="course-search-notice" data-search-clear="course-clear-filters">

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
                                            @include('front.courses.partials.trainer-rating', ['summary' => $trainerRatings[$c->trainer_id] ?? null])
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

@section('scripts')
    <script src="{{asset('front/js/search-ajax.js')}}"></script>
@endsection
