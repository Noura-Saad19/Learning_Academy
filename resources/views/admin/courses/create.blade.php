@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.courses.create_title') }}</h6>
        <a class="btn btn-primary" href="{{route('admin.courses.index')}}">{{ __('admin.courses.back') }}</a>
    </div>

    <form method="post" action="{{route('admin.courses.store')}}" enctype="multipart/form-data">
        @csrf
        <p class="form-note">{{ __('common.all_fields_required') }}</p>

        <div class="mb-3">
            <label class="form-label" for="name">{{ __('admin.courses.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{old('name')}}" maxlength="50" aria-required="true" required
                   aria-describedby="name-error">
            <div class="invalid-feedback" id="name-error">@error('name'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="category_id">{{ __('admin.courses.category') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror"
                    aria-required="true" required aria-describedby="category_id-error">
                @foreach($cats as $cat)
                    <option value="{{$cat->id}}" @if((string) old('category_id') === (string) $cat->id) selected @endif>{{$cat->name}}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="category_id-error">@error('category_id'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="trainer_id">{{ __('admin.courses.trainer') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="trainer_id" id="trainer_id" class="form-select @error('trainer_id') is-invalid @enderror"
                    aria-required="true" required aria-describedby="trainer_id-error">
                @foreach($trainers as $trainer)
                    <option value="{{$trainer->id}}" @if((string) old('trainer_id') === (string) $trainer->id) selected @endif>{{$trainer->name}}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="trainer_id-error">@error('trainer_id'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="price">{{ __('admin.courses.price') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="price" id="price" class="form-control @error('price') is-invalid @enderror"
                   value="{{old('price')}}" maxlength="20" aria-required="true" required
                   aria-describedby="price-error">
            <div class="invalid-feedback" id="price-error">@error('price'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="small_desc">{{ __('admin.courses.small_desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="small_desc" id="small_desc" class="form-control @error('small_desc') is-invalid @enderror"
                   value="{{old('small_desc')}}" maxlength="191" aria-required="true" required
                   aria-describedby="small_desc-help small_desc-error">
            <small class="form-text text-muted" id="small_desc-help">{{ __('admin.courses.small_desc_help') }}</small>
            <div class="invalid-feedback" id="small_desc-error">@error('small_desc'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="desc">{{ __('admin.courses.desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea name="desc" id="desc" class="form-control @error('desc') is-invalid @enderror"
                      cols="30" rows="10" aria-required="true" required aria-describedby="desc-error">{{old('desc')}}</textarea>
            <div class="invalid-feedback" id="desc-error">@error('desc'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="img">{{ __('admin.courses.image') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                   accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-required="true" required
                   aria-describedby="img-help img-error">
            <small class="form-text text-muted" id="img-help">{{ __('admin.courses.image_help') }}</small>
            <div class="invalid-feedback" id="img-error">@error('img'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('admin.courses.submit') }}</button>
    </form>
@endsection
