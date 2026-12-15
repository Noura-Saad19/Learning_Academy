@extends('trainer.layout')
@section('title', __('trainer.courses.create_title'))
@php
    // Every field carries its own message under it, so the layout's box at the
    // top prints only what is left in one.
    view()->share('inlineFields', ['name', 'name_ar', 'category_id', 'language', 'small_desc', 'desc', 'img']);
@endphp
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">{{ __('trainer.course.back') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.courses.eyebrow') }}</p>
            <h1>{{ __('trainer.courses.create_title') }}</h1>
            <p>{{ __('trainer.courses.intro') }}</p>
        </div>
    </section>

    {{-- The workspace's own form: .form-stack gives every field the same box,
         label and hint as the lesson form, which is the form a trainer already
         knows. The page used to be written with Bootstrap's classes, and this
         area does not load Bootstrap, so every field on it was the browser's
         own control. --}}
    <form class="card settings form-stack" method="post" action="{{ route('trainer.courses.store') }}" enctype="multipart/form-data">
        @csrf

        <label for="name">{{ __('trainer.courses.name') }}</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="50"
               aria-describedby="name-hint" @error('name') aria-invalid="true" @enderror>
        <span class="field-hint" id="name-hint">{{ __('trainer.courses.name_hint') }}</span>
        @error('name')<span class="field-error">{{ implode(' ', $errors->get('name')) }}</span>@enderror

        <label for="name_ar">{{ __('trainer.courses.name_ar') }}</label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" value="{{ old('name_ar') }}" maxlength="50"
               aria-describedby="name_ar-hint" @error('name_ar') aria-invalid="true" @enderror>
        <span class="field-hint" id="name_ar-hint">{{ __('trainer.courses.name_ar_hint') }}</span>
        @error('name_ar')<span class="field-error">{{ implode(' ', $errors->get('name_ar')) }}</span>@enderror

        <label for="category_id">{{ __('trainer.courses.category') }} <span class="req" aria-hidden="true">*</span></label>
        <select id="category_id" name="category_id" required @error('category_id') aria-invalid="true" @enderror>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @if ((string) old('category_id') === (string) $category->id) selected @endif>{{ $category->displayName() }}</option>
            @endforeach
        </select>
        @error('category_id')<span class="field-error">{{ implode(' ', $errors->get('category_id')) }}</span>@enderror

        <label for="language">{{ __('trainer.courses.language') }} <span class="req" aria-hidden="true">*</span></label>
        <select id="language" name="language" required @error('language') aria-invalid="true" @enderror>
            @foreach (\App\Models\Course::LANGUAGES as $code => $label)
                <option value="{{ $code }}" @if (old('language') === $code) selected @endif>{{ $label }}</option>
            @endforeach
        </select>
        @error('language')<span class="field-error">{{ implode(' ', $errors->get('language')) }}</span>@enderror

        <label for="small_desc">{{ __('trainer.courses.small_desc') }} <span class="req" aria-hidden="true">*</span></label>
        <input id="small_desc" name="small_desc" type="text" value="{{ old('small_desc') }}" maxlength="191"
               required @error('small_desc') aria-invalid="true" @enderror>
        @error('small_desc')<span class="field-error">{{ implode(' ', $errors->get('small_desc')) }}</span>@enderror

        <label for="desc">{{ __('trainer.courses.desc') }} <span class="req" aria-hidden="true">*</span></label>
        <textarea id="desc" name="desc" rows="6" required @error('desc') aria-invalid="true" @enderror>{{ old('desc') }}</textarea>
        @error('desc')<span class="field-error">{{ implode(' ', $errors->get('desc')) }}</span>@enderror

        <label for="img">{{ __('trainer.courses.image') }}</label>
        <input id="img" name="img" type="file" accept="image/jpeg,image/png"
               aria-describedby="img-hint" @error('img') aria-invalid="true" @enderror>
        <span class="field-hint" id="img-hint">{{ __('trainer.courses.image_hint') }}</span>
        @error('img')<span class="field-error">{{ implode(' ', $errors->get('img')) }}</span>@enderror

        <span class="field-hint">{{ __('trainer.courses.price_note') }}</span>

        <button class="button button-primary" type="submit">{{ __('trainer.courses.submit') }}</button>
    </form>
@endsection
