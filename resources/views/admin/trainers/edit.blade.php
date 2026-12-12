@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','phone','speciality','img']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.trainers.edit_title', ['name' => $trainers->name]) }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.trainers.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$trainers->id}}">

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.trainers.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $trainers->name)}}" maxlength="50" autocomplete="name"
                       aria-required="true" required aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">{{ __('admin.trainers.phone') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="tel" inputmode="tel" name="phone" id="phone" placeholder="{{ __('placeholders.phone') }}" class="form-control @error('phone') is-invalid @enderror"
                       value="{{old('phone', $trainers->phone)}}" maxlength="20" autocomplete="tel"
                       aria-describedby="phone-error">
                <div class="invalid-feedback" id="phone-error">@error('phone'){{ implode(' ', $errors->get('phone')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">{{ __('admin.trainers.speciality') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="speciality" id="speciality" placeholder="{{ __('placeholders.category_name_lower') }}" class="form-control @error('speciality') is-invalid @enderror"
                       value="{{old('speciality', $trainers->speciality)}}" maxlength="50" aria-required="true" required
                       aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.trainers.current_image') }}</h2>

                @php($trainerPhotoExists = $trainers->img && is_file(public_path('uploads/trainers/'.$trainers->img)))
                <div class="image-preview" data-image-preview>
                    {{-- the frame keeps its image element for the preview script; a
                         missing file leaves it empty and shows the words instead --}}
                    <img src="{{ $trainerPhotoExists ? asset('uploads/trainers/'.$trainers->img) : '' }}"
                         alt="{{ $trainers->name }}" data-image-preview-img @if(! $trainerPhotoExists) hidden @endif>
                    <span class="image-preview-empty" data-image-preview-empty @if($trainerPhotoExists) hidden @endif>{{ __('common.no_photo') }}</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="img">{{ __('admin.trainers.replace_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error"
                           data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">{{ __('admin.trainers.keep_image') }}</small>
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
