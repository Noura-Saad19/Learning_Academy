@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','phone','speciality','img','can_remove_students']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.trainers.create_title') }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.trainers.store')}}" enctype="multipart/form-data">
        @csrf

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.trainers.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" class="form-control @error('name', 'admin') is-invalid @enderror"
                       value="{{form_old('admin', 'name')}}" maxlength="50" autocomplete="name" aria-required="true" required
                       aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name', 'admin'){{ implode(' ', $errors->getBag('admin')->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">{{ __('admin.trainers.phone') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="tel" inputmode="tel" name="phone" id="phone" placeholder="{{ __('placeholders.phone') }}" class="form-control @error('phone', 'admin') is-invalid @enderror"
                       value="{{form_old('admin', 'phone')}}" maxlength="20" autocomplete="tel" aria-describedby="phone-error">
                <div class="invalid-feedback" id="phone-error">@error('phone', 'admin'){{ implode(' ', $errors->getBag('admin')->get('phone')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">{{ __('admin.trainers.speciality') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="speciality" id="speciality" placeholder="{{ __('placeholders.category_name_lower') }}" class="form-control @error('speciality', 'admin') is-invalid @enderror"
                       value="{{form_old('admin', 'speciality')}}" maxlength="50" aria-required="true" required
                       aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality', 'admin'){{ implode(' ', $errors->getBag('admin')->get('speciality')) }}@enderror</div>
            </div>

            {{-- The one capability a trainer can be given: taking a student off
                 a course they teach. It starts off for everyone, and the table
                 behind it takes any further ability by name, so the next one
                 needs a checkbox here rather than a new column. --}}
            <div class="mb-3">
                {{-- Posted before the box, so an unticked box still answers
                     "no" instead of arriving as nothing at all. --}}
                <input type="hidden" name="can_remove_students" value="0">
                <div class="form-check">
                    <input class="form-check-input @error('can_remove_students', 'admin') is-invalid @enderror" type="checkbox" name="can_remove_students" id="can_remove_students" value="1"{{ form_old('admin', 'can_remove_students') ? ' checked' : '' }} aria-describedby="can_remove_students-help can_remove_students-error">
                    <label class="form-check-label" for="can_remove_students">{{ __('admin.trainers.can_remove_students') }}</label>
                    <div class="invalid-feedback" id="can_remove_students-error">@error('can_remove_students', 'admin'){{ implode(' ', $errors->getBag('admin')->get('can_remove_students')) }}@enderror</div>
                </div>
                <small class="form-text text-muted" id="can_remove_students-help">{{ __('admin.trainers.can_remove_students_help') }}</small>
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
                    <input type="file" name="img" id="img" class="form-control @error('img', 'admin') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-required="true" required
                           aria-describedby="img-help img-error" data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">{{ __('admin.trainers.image_help') }}</small>
                    <div class="invalid-feedback" id="img-error">@error('img', 'admin'){{ implode(' ', $errors->getBag('admin')->get('img')) }}@enderror</div>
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
