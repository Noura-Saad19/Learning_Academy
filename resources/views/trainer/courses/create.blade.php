@extends('trainer.layout')
@section('title', __('trainer.courses.create_title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">{{ __('trainer.course.back') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.courses.eyebrow') }}</p>
            <h1>{{ __('trainer.courses.create_title') }}</h1>
            <p>{{ __('trainer.courses.intro') }}</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="card" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="card" method="post" action="{{ route('trainer.courses.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
            <label class="form-label" for="name">{{ __('trainer.courses.name') }}</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text"
                   value="{{ old('name') }}" maxlength="50" aria-describedby="name-hint name-error">
            <p class="form-hint" id="name-hint">{{ __('trainer.courses.name_hint') }}</p>
            <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="name_ar">{{ __('trainer.courses.name_ar') }}</label>
            <input class="form-control @error('name_ar') is-invalid @enderror" id="name_ar" name="name_ar" type="text"
                   dir="rtl" value="{{ old('name_ar') }}" maxlength="50" aria-describedby="name_ar-hint">
            <p class="form-hint" id="name_ar-hint">{{ __('trainer.courses.name_ar_hint') }}</p>
            <div class="invalid-feedback" id="name_ar-error">@error('name_ar'){{ implode(' ', $errors->get('name_ar')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="category_id">{{ __('trainer.courses.category') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @if ((string) old('category_id') === (string) $category->id) selected @endif>{{ $category->displayName() }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="category_id-error">@error('category_id'){{ implode(' ', $errors->get('category_id')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="language">{{ __('trainer.courses.language') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select class="form-select @error('language') is-invalid @enderror" id="language" name="language" required>
                @foreach (\App\Models\Course::LANGUAGES as $code => $label)
                    <option value="{{ $code }}" @if (old('language') === $code) selected @endif>{{ $label }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="language-error">@error('language'){{ implode(' ', $errors->get('language')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="small_desc">{{ __('trainer.courses.small_desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input class="form-control @error('small_desc') is-invalid @enderror" id="small_desc" name="small_desc" type="text"
                   value="{{ old('small_desc') }}" maxlength="191" required>
            <div class="invalid-feedback" id="small_desc-error">@error('small_desc'){{ implode(' ', $errors->get('small_desc')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="desc">{{ __('trainer.courses.desc') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea class="form-control @error('desc') is-invalid @enderror" id="desc" name="desc" rows="6" required>{{ old('desc') }}</textarea>
            <div class="invalid-feedback" id="desc-error">@error('desc'){{ implode(' ', $errors->get('desc')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="img">{{ __('trainer.courses.image') }}</label>
            <input class="form-control @error('img') is-invalid @enderror" id="img" name="img" type="file"
                   accept="image/jpeg,image/png" aria-describedby="img-hint">
            <p class="form-hint" id="img-hint">{{ __('trainer.courses.image_hint') }}</p>
            <div class="invalid-feedback" id="img-error">@error('img'){{ implode(' ', $errors->get('img')) }}@enderror</div>
        </div>

        <p class="form-hint">{{ __('trainer.courses.price_note') }}</p>

        <button class="button button-primary" type="submit">{{ __('trainer.courses.submit') }}</button>
    </form>
@endsection
