@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','category_id','language','trainer_id','price','capacity','small_desc','desc','img']); @endphp
    @include('admin.inc.breadcrumb', ['trail' => [
        ['label' => __('admin.courses.title'), 'url' => route('admin.courses.index')],
        ['label' => __('admin.courses.edit_title', ['name' => $courses->name])],
    ]])

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.courses.edit_title', ['name' => $courses->name]) }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.courses.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$courses->id}}">

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.courses.name') }}</label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.course_name') }}" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $courses->name)}}" maxlength="50"
                       aria-describedby="name-hint name-error">
                <p class="form-hint" id="name-hint">{{ __('admin.courses.name_hint') }}</p>
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="name_ar">{{ __('admin.courses.name_ar') }}</label>
                <input type="text" name="name_ar" id="name_ar" placeholder="{{ __('placeholders.course_name_ar') }}"
                       class="form-control @error('name_ar') is-invalid @enderror" dir="rtl"
                       value="{{ old('name_ar', $courses->name_ar) }}" maxlength="50" aria-describedby="name_ar-hint name_ar-error">
                <p class="form-hint" id="name_ar-hint">{{ __('admin.courses.name_ar_hint') }}</p>
                <div class="invalid-feedback" id="name_ar-error">@error('name_ar'){{ implode(' ', $errors->get('name_ar')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="category_id">{{ __('admin.courses.category') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <select data-searchable data-search-url="{{ route('admin.search.categories') }}" name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="category_id-error">
                    @foreach($cats as $cat)
                        <option value="{{$cat->id}}"
                                @if((string) old('category_id', $courses->category_id) === (string) $cat->id) selected @endif>{{$cat->displayName()}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="category_id-error">@error('category_id'){{ implode(' ', $errors->get('category_id')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="language">{{ __('common.language') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <select name="language" id="language" class="form-select @error('language') is-invalid @enderror"
                        aria-required="true" required aria-describedby="language-help language-error">
                    <option value="" @if(old('language') === null) selected @endif disabled>{{ __('admin.courses.choose_language') }}</option>
                    @foreach($languages as $code => $label)
                        <option value="{{$code}}" @if(old('language', $courses->language) === $code) selected @endif>{{$label}}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted" id="language-help">{{ __('admin.courses.language_help') }}</small>
                <div class="invalid-feedback" id="language-error">@error('language'){{ implode(' ', $errors->get('language')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="trainer_id">{{ __('admin.courses.trainer') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <select data-searchable data-search-url="{{ route('admin.search.trainers') }}" name="trainer_id" id="trainer_id" class="form-select @error('trainer_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="trainer_id-error">
                    @foreach($trainers as $trainer)
                        <option value="{{$trainer->id}}"
                                @if((string) old('trainer_id', $courses->trainer_id) === (string) $trainer->id) selected @endif>{{$trainer->name}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="trainer_id-error">@error('trainer_id'){{ implode(' ', $errors->get('trainer_id')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="price">{{ __('admin.courses.price') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="number" name="price" id="price" class="form-control @error('price') is-invalid @enderror"
                       value="{{old('price', $courses->price)}}" min="0" max="{{$price_max}}" step="1" inputmode="numeric"
                       aria-required="true" required aria-describedby="price-help price-error">
                <small class="form-text text-muted" id="price-help">{{ __('admin.courses.price_help', ['max' => number_format($price_max)]) }}</small>
                <div class="invalid-feedback" id="price-error">@error('price'){{ implode(' ', $errors->get('price')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="capacity">{{ __('admin.courses.capacity') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="number" name="capacity" id="capacity" class="form-control @error('capacity') is-invalid @enderror"
                       value="{{old('capacity', $courses->capacity)}}" min="1" max="{{$capacity_max}}" step="1" inputmode="numeric"
                       aria-describedby="capacity-help capacity-error capacity-warning">
                <small class="form-text text-muted" id="capacity-help">{{ __('admin.courses.capacity_help', ['max' => number_format($capacity_max)]) }}</small>
                <div class="invalid-feedback" id="capacity-error">@error('capacity'){{ implode(' ', $errors->get('capacity')) }}@enderror</div>
                @include('admin.courses.capacity-warning', ['enrolledCount' => $enrolledCount])
            </div>

            <div class="mb-3">
                <label class="form-label" for="completion_threshold">{{ __('admin.courses.completion_threshold') }}</label>
                <input type="number" name="completion_threshold" id="completion_threshold"
                       class="form-control @error('completion_threshold') is-invalid @enderror"
                       value="{{ old('completion_threshold', $courses->completion_threshold ?? 80) }}" min="0" max="100" step="1" inputmode="numeric"
                       aria-describedby="completion_threshold-help completion_threshold-error">
                <small class="form-text text-muted" id="completion_threshold-help">{{ __('admin.courses.completion_threshold_help') }}</small>
                <div class="invalid-feedback" id="completion_threshold-error">@error('completion_threshold'){{ implode(' ', $errors->get('completion_threshold')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="small_desc">{{ __('admin.courses.small_desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="small_desc" id="small_desc" placeholder="{{ __('placeholders.course_small_desc') }}" class="form-control @error('small_desc') is-invalid @enderror"
                       value="{{old('small_desc', $courses->small_desc)}}" maxlength="191" aria-required="true" required
                       aria-describedby="small_desc-help small_desc-error">
                <small class="form-text text-muted" id="small_desc-help">{{ __('admin.courses.small_desc_help') }}</small>
                <div class="invalid-feedback" id="small_desc-error">@error('small_desc'){{ implode(' ', $errors->get('small_desc')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="desc">{{ __('admin.courses.desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <textarea name="desc" id="desc" placeholder="{{ __('placeholders.course_desc') }}" class="form-control @error('desc') is-invalid @enderror"
                          cols="30" rows="10" aria-required="true" required aria-describedby="desc-error">{{old('desc', $courses->desc)}}</textarea>
                <div class="invalid-feedback" id="desc-error">@error('desc'){{ implode(' ', $errors->get('desc')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.courses.current_image') }}</h2>

                <div class="image-preview" data-image-preview>
                    <img src="{{asset('uploads/Courses/'.$courses->img)}}" alt="{{$courses->name}}"
                         data-image-preview-img>
                    <span class="image-preview-empty" data-image-preview-empty hidden>{{ __('common.no_photo') }}</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="img">{{ __('admin.courses.replace_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error"
                           data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">{{ __('admin.courses.keep_image') }}</small>
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_img" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_img" id="remove_img" value="1"
                               @if(old('remove_img')) checked @endif>
                        <label class="form-check-label" for="remove_img">{{ __('admin.courses.remove_image') }}</label>
                        <p class="form-text mb-0">{{ __('admin.courses.remove_image_hint') }}</p>
                    </div>

                    <div class="invalid-feedback" id="img-error">@error('img'){{ implode(' ', $errors->get('img')) }}@enderror</div>
                </div>
            </div>

            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.courses.lessons') }}</h2>
                <p class="form-text">{{ __('admin.courses.lessons_hint') }}</p>
                <a class="btn btn-outline-primary" href="{{route('admin.lessons.index',$courses->id)}}">{{ __('admin.courses.lessons') }}</a>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.courses.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.courses.index')}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>

    @include('admin.inc.image-preview-script')
@endsection
