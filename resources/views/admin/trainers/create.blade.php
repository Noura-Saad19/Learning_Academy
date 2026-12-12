@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','phone','speciality','img']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.trainers.create_title') }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.trainers.store')}}" enctype="multipart/form-data">
        @csrf

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.trainers.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name')}}" maxlength="50" autocomplete="name" aria-required="true" required
                       aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">{{ __('admin.trainers.phone') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="tel" inputmode="tel" name="phone" id="phone" placeholder="{{ __('placeholders.phone') }}" class="form-control @error('phone') is-invalid @enderror"
                       value="{{old('phone')}}" maxlength="20" autocomplete="tel" aria-describedby="phone-error">
                <div class="invalid-feedback" id="phone-error">@error('phone'){{ implode(' ', $errors->get('phone')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">{{ __('admin.trainers.speciality') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="speciality" id="speciality" placeholder="{{ __('placeholders.category_name_lower') }}" class="form-control @error('speciality') is-invalid @enderror"
                       value="{{old('speciality')}}" maxlength="50" aria-required="true" required
                       aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.trainers.photo_heading') }}</h2>

                <div class="image-preview" data-image-preview>
                    <img src="" alt="" hidden data-image-preview-img>
                    <span class="image-preview-empty" data-image-preview-empty>{{ __('common.no_photo') }}</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="img">{{ __('admin.trainers.image') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-required="true" required
                           aria-describedby="img-help img-error" data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">{{ __('admin.trainers.image_help') }}</small>
                    <div class="invalid-feedback" id="img-error">@error('img'){{ implode(' ', $errors->get('img')) }}@enderror</div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.trainers.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.trainers.index')}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>

    @include('admin.inc.image-preview-script')
@endsection
