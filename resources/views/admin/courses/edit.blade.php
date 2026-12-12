@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.courses.edit_title', ['name' => $courses->name]) }}</h6>
        <a class="btn btn-primary" href="{{route('admin.courses.index')}}">{{ __('admin.courses.back') }}</a>
    </div>

    <form method="post" action="{{route('admin.courses.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$courses->id}}">
        <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

        <div class="mb-3">
            <label class="form-label" for="name">{{ __('admin.courses.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{old('name', $courses->name)}}" maxlength="50" aria-required="true" required
                   aria-describedby="name-error">
            <div class="invalid-feedback" id="name-error">@error('name'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="category_id">{{ __('admin.courses.category') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror"
                    aria-required="true" required aria-describedby="category_id-error">
                @foreach($cats as $cat)
                    <option value="{{$cat->id}}"
                            @if((string) old('category_id', $courses->category_id) === (string) $cat->id) selected @endif>{{$cat->name}}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="category_id-error">@error('category_id'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="trainer_id">{{ __('admin.courses.trainer') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="trainer_id" id="trainer_id" class="form-select @error('trainer_id') is-invalid @enderror"
                    aria-required="true" required aria-describedby="trainer_id-error">
                @foreach($trainers as $trainer)
                    <option value="{{$trainer->id}}"
                            @if((string) old('trainer_id', $courses->trainer_id) === (string) $trainer->id) selected @endif>{{$trainer->name}}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="trainer_id-error">@error('trainer_id'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="price">{{ __('admin.courses.price') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="price" id="price" class="form-control @error('price') is-invalid @enderror"
                   value="{{old('price', $courses->price)}}" maxlength="20" aria-required="true" required
                   aria-describedby="price-error">
            <div class="invalid-feedback" id="price-error">@error('price'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="small_desc">{{ __('admin.courses.small_desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="small_desc" id="small_desc" class="form-control @error('small_desc') is-invalid @enderror"
                   value="{{old('small_desc', $courses->small_desc)}}" maxlength="191" aria-required="true" required
                   aria-describedby="small_desc-help small_desc-error">
            <small class="form-text text-muted" id="small_desc-help">{{ __('admin.courses.small_desc_help') }}</small>
            <div class="invalid-feedback" id="small_desc-error">@error('small_desc'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="desc">{{ __('admin.courses.desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea name="desc" id="desc" class="form-control @error('desc') is-invalid @enderror"
                      cols="30" rows="10" aria-required="true" required aria-describedby="desc-error">{{old('desc', $courses->desc)}}</textarea>
            <div class="invalid-feedback" id="desc-error">@error('desc'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <p class="form-label mb-2">{{ __('admin.courses.current_image') }}</p>
            <img src="{{asset('uploads/Courses/'.$courses->img)}}" width="100px" class="py-3" alt="{{$courses->name}}">
        </div>

        <div class="mb-3">
            <label class="form-label" for="img">{{ __('admin.courses.replace_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
            <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                   accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error">
            <small class="form-text text-muted" id="img-help">{{ __('admin.courses.keep_image') }}</small>
            <div class="invalid-feedback" id="img-error">@error('img'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('admin.courses.submit') }}</button>
    </form>
@endsection
