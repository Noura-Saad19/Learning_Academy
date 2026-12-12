@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','category_id','language','trainer_id','price','small_desc','desc','img']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>Courses / Edit /{{$courses->name}}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.courses.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$courses->id}}">

        <div class="form-main">
            <p class="form-note">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>

            <div class="mb-3">
                <label class="form-label" for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $courses->name)}}" maxlength="50" aria-required="true" required
                       aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="category_id">Category <span class="text-danger" aria-hidden="true">*</span></label>
                <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="category_id-error">
                    @foreach($cats as $cat)
                        <option value="{{$cat->id}}"
                                @if((string) old('category_id', $courses->category_id) === (string) $cat->id) selected @endif>{{$cat->name}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="category_id-error">@error('category_id'){{ implode(' ', $errors->get('category_id')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="language">Language <span class="text-danger" aria-hidden="true">*</span></label>
                <select name="language" id="language" class="form-select @error('language') is-invalid @enderror"
                        aria-required="true" required aria-describedby="language-help language-error">
                    <option value="" @if(old('language') === null) selected @endif disabled>Choose a language</option>
                    @foreach($languages as $code => $label)
                        <option value="{{$code}}" @if(old('language', $courses->language) === $code) selected @endif>{{$label}}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted" id="language-help">The language the course is taught in. An Arabic course is a separate course with its own title and description.</small>
                <div class="invalid-feedback" id="language-error">@error('language'){{ implode(' ', $errors->get('language')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="trainer_id">Trainer <span class="text-danger" aria-hidden="true">*</span></label>
                <select name="trainer_id" id="trainer_id" class="form-select @error('trainer_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="trainer_id-error">
                    @foreach($trainers as $trainer)
                        <option value="{{$trainer->id}}"
                                @if((string) old('trainer_id', $courses->trainer_id) === (string) $trainer->id) selected @endif>{{$trainer->name}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="trainer_id-error">@error('trainer_id'){{ implode(' ', $errors->get('trainer_id')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="price">Price <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="number" name="price" id="price" class="form-control @error('price') is-invalid @enderror"
                       value="{{old('price', $courses->price)}}" min="0" max="{{$price_max}}" step="1" inputmode="numeric"
                       aria-required="true" required aria-describedby="price-help price-error">
                <small class="form-text text-muted" id="price-help">Whole dollars, from 0 to {{number_format($price_max)}}.</small>
                <div class="invalid-feedback" id="price-error">@error('price'){{ implode(' ', $errors->get('price')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="small_desc">Small description <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="small_desc" id="small_desc" class="form-control @error('small_desc') is-invalid @enderror"
                       value="{{old('small_desc', $courses->small_desc)}}" maxlength="191" aria-required="true" required
                       aria-describedby="small_desc-help small_desc-error">
                <small class="form-text text-muted" id="small_desc-help">One line, shown on the course cards.</small>
                <div class="invalid-feedback" id="small_desc-error">@error('small_desc'){{ implode(' ', $errors->get('small_desc')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="desc">Description <span class="text-danger" aria-hidden="true">*</span></label>
                <textarea name="desc" id="desc" class="form-control @error('desc') is-invalid @enderror"
                          cols="30" rows="10" aria-required="true" required aria-describedby="desc-error">{{old('desc', $courses->desc)}}</textarea>
                <div class="invalid-feedback" id="desc-error">@error('desc'){{ implode(' ', $errors->get('desc')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">Current image</h2>

                <div class="image-preview" data-image-preview>
                    <img src="{{asset('uploads/Courses/'.$courses->img)}}" alt="{{$courses->name}}"
                         data-image-preview-img>
                    <span class="image-preview-empty" data-image-preview-empty hidden>No photo chosen yet.</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="img">Replace image <span class="text-muted">(optional)</span></label>
                    <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error"
                           data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">Leave this empty to keep the photo above. A JPG or PNG.</small>
                    <div class="invalid-feedback" id="img-error">@error('img'){{ implode(' ', $errors->get('img')) }}@enderror</div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit</button>
                <a class="btn btn-outline-primary" href="{{route('admin.courses.index')}}">Cancel</a>
            </div>
        </aside>
    </form>

    @include('admin.inc.image-preview-script')
@endsection
