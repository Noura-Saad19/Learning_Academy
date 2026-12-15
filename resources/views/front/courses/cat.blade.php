
@extends('front.layout')

@section('title', $Categories->displayName().' courses')

@section('meta_description', __('front.meta.category', ['category' => $Categories->displayName(), 'academy' => \App\Support\Academy::name()]))

@section('styles')
    {{-- custom.js turns every select into a nice-select box, and this is the
         stylesheet that plugin needs to draw it as one closed box. --}}
    <link rel="stylesheet" href="{{\App\Support\Asset::url('front/css/nice-select.css')}}">
@endsection

@section('content')


    <div id="front-course-listing" data-ajax-list>
    <div data-list-part="breadcrumb">
    @include('front.inc.breadcrumb', [
        'heading' => __('front.courses.heading'),
        'crumbs' => [
            ['label' => __('front.courses.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('front.courses.crumb_courses'), 'url' => route('front.homepage').'#courses'],
            ['label' => $Categories->displayName()],
        ],
    ])
    </div>

    <!--::review_part start::-->
    <section class="special_cource padding_top pb-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-5 ">
                    <div class="section_tittle text-center">
                        <p>{{ __('front.courses.eyebrow') }}</p>
                        {{-- the page's one h1: the list of courses in this
                             category is what the page is about --}}
                        <h1>{{ __('front.courses.title') }}</h1>
                    </div>
                </div>
            </div>
            <form method="get" action="{{route('front.courses.category', $Categories->id)}}" class="row mb-5 filter-bar--site"
                  data-list-form id="course-search-form" data-list-category="{{$Categories->id}}">
                <div class="col-lg-3 mb-2">
                    <input class="form-control filter-control" type="text" name="q" id="course-search-input" value="{{$q}}" maxlength="100"
                           placeholder="{{ __('front.courses.search_placeholder') }}" aria-label="{{ __('front.courses.search_placeholder') }}">
                </div>
                <div class="col-lg-3 mb-2">
                    <select name="category_id" class="form-control filter-control" aria-label="Category" data-native-select>
                        @foreach($Category as $cat)
                            <option value="{{$cat->id}}" @if($cat->id == $Categories->id) selected @endif>{{$cat->displayName()}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 mb-2">
                    <select name="trainer_id" class="form-control filter-control" aria-label="Trainer" data-native-select>
                        <option value="">{{ __('front.courses.all_trainers') }}</option>
                        @foreach($Trainers as $trainer)
                            <option value="{{$trainer->id}}" @if((string) $trainer->id === (string) $trainer_id) selected @endif>{{$trainer->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 mb-2">
                    <div class="form-select">
                        <select name="language" class="form-control filter-control" aria-label="{{ __('front.courses.all_languages') }}" data-native-select>
                            <option value="">{{ __('front.courses.all_languages') }}</option>
                            @foreach($languages as $code => $label)
                                <option value="{{$code}}" @if((string) $code === (string) $language) selected @endif>{{$label}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-lg-auto mb-2">
                    <button type="submit" class="btn_1 search-icon-btn filter-control filter-control--icon" id="course-search-button"
                            aria-label="{{ __('search.button') }}" title="{{ __('search.button') }}">
                        <i class="ti-search" aria-hidden="true"></i></button>
                </div>
                <div class="col-12" id="course-clear-filters">
                    <a data-list-clear data-list-link @if($q === '' && !$trainer_id && !$language) hidden @endif href="{{route('front.courses.category', $Categories->id)}}">{{ __('front.courses.clear_filters') }}</a>
                </div>
            </form>

            <p id="course-search-notice" data-list-notice class="text-center mb-0" role="status" aria-live="polite"></p>

            <div class="row" id="course-results" data-list-part="results" tabindex="-1">
                @if($Courses->isEmpty())
                    <div class="col-12">
                        @if($q === '' && !$trainer_id && !$language)
                            {{-- nothing was filtered: the category is simply empty --}}
                            <p class="text-center">{{ __('front.courses.empty_category') }}</p>
                        @else
                            <p class="text-center">{{ __('front.courses.empty') }}</p>
                        @endif
                    </div>
                @endif

                @foreach($Courses as $c)
                    <div class="col-sm-6 col-lg-4 mb-5">
                        <div class="single_special_cource">
                            <img src="{{ $c->imageUrl() }}" class="special_img" alt="">
                            <div class="special_cource_text">
                                {{-- the badge says which category the course is in;
                                     it is a label, not a way to navigate --}}
                                <span class="btn_4">{{$c->Category->displayName()}}</span>
                                <h4>{{$c->formatted_price}}</h4>
                                <a href="{{ route('front.show' ,  [$c->Category->id,$c->id])  }}"><h3>{{$c->displayName()}}</h3></a>
                                @include('front.courses.partials.course-rating', ['course' => $c, 'summary' => $courseRatings[$c->id] ?? null])
                                <p>{{$c->small_desc}}</p>
                                <div class="author_info">
                                    <div class="author_img">
                                        <img src="{{ $c->Trainer->photoUrl() }}" alt="">
                                        <div class="author_info_text">
                                            <p>{{ __('front.courses.conducted_by') }}</p>
                                            <h5>{{$c->Trainer->name}}</h5>
                                            @include('front.courses.partials.trainer-rating', ['summary' => $trainerRatings[$c->trainer_id] ?? null])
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
    </div>
    <!--::blog_part end::-->

@endsection

@section('scripts')
    <script src="{{\App\Support\Asset::url('js/list-search.js')}}"></script>
@endsection
