@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>Trainers / Edit /{{$trainers->name}}</h6>
        <a class="btn btn-primary" href="{{route('admin.trainers.index')}}">Back</a>
    </div>

    <form method="post" action="{{route('admin.trainers.update')}}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{$trainers->id}}">
        <p class="form-note">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>

        <div class="mb-3">
            <label class="form-label" for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{old('name', $trainers->name)}}" maxlength="50" autocomplete="name"
                   aria-required="true" required aria-describedby="name-error">
            <div class="invalid-feedback" id="name-error">@error('name'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror"
                   value="{{old('phone', $trainers->phone)}}" maxlength="20" autocomplete="tel"
                   aria-describedby="phone-error">
            <div class="invalid-feedback" id="phone-error">@error('phone'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="speciality">Speciality <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="speciality" id="speciality" class="form-control @error('speciality') is-invalid @enderror"
                   value="{{old('speciality', $trainers->speciality)}}" maxlength="50" aria-required="true" required
                   aria-describedby="speciality-error">
            <div class="invalid-feedback" id="speciality-error">@error('speciality'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <p class="form-label mb-2">Current image</p>
            <img src="{{asset('uploads/trainers/'.$trainers->img)}}" width="100px" class="py-3"
                 alt="{{$trainers->name}}">
        </div>

        <div class="mb-3">
            <label class="form-label" for="img">Replace image <span class="text-muted">(optional)</span></label>
            <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                   accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error">
            <small class="form-text text-muted" id="img-help">Leave this empty to keep the photo above. A JPG or PNG.</small>
            <div class="invalid-feedback" id="img-error">@error('img'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">Submit</button>
    </form>
@endsection
