@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','phone','speciality','img']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>Trainers / Edit /{{$trainers->name}}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.trainers.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$trainers->id}}">

        <div class="form-main">
            <p class="form-note">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>

            <div class="mb-3">
                <label class="form-label" for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $trainers->name)}}" maxlength="50" autocomplete="name"
                       aria-required="true" required aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
                <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror"
                       value="{{old('phone', $trainers->phone)}}" maxlength="20" autocomplete="tel"
                       aria-describedby="phone-error">
                <div class="invalid-feedback" id="phone-error">@error('phone'){{ implode(' ', $errors->get('phone')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">Speciality <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="speciality" id="speciality" class="form-control @error('speciality') is-invalid @enderror"
                       value="{{old('speciality', $trainers->speciality)}}" maxlength="50" aria-required="true" required
                       aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">Current image</h2>

                <div class="image-preview" data-image-preview>
                    <img src="{{asset('uploads/trainers/'.$trainers->img)}}" alt="{{$trainers->name}}"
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
                <a class="btn btn-outline-primary" href="{{route('admin.trainers.index')}}">Cancel</a>
            </div>
        </aside>
    </form>

    @include('admin.inc.image-preview-script')
@endsection
