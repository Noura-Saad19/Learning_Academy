@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','email','speciality']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>Student / Edit /{{$students->name}}</h6>
    </div>

    {{-- the edit form posts to the update route, which reads the id from the
         hidden field below; it used to post to store and create a second row --}}
    <form class="form-split" method="post" action="{{route('admin.students.update')}}">
        @csrf
        <input type="hidden" name="id" value="{{$students->id}}">

        <div class="form-main">
            <p class="form-note">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>

            <div class="mb-3">
                <label class="form-label" for="name">Name <span class="text-muted">(optional)</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $students->name)}}" maxlength="50" autocomplete="name"
                       aria-describedby="name-help name-error">
                <small class="form-text text-muted" id="name-help">Left empty, the student keeps the name they already have.</small>
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                       value="{{old('email', $students->email)}}" maxlength="50" autocomplete="email"
                       aria-required="true" required aria-describedby="email-error">
                <div class="invalid-feedback" id="email-error">@error('email'){{ implode(' ', $errors->get('email')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">Speciality <span class="text-muted">(optional)</span></label>
                <input type="text" name="speciality" id="speciality" class="form-control @error('speciality') is-invalid @enderror"
                       value="{{old('speciality', $students->speciality)}}" maxlength="20" aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit</button>
                <a class="btn btn-outline-primary" href="{{route('admin.students.index')}}">Cancel</a>
            </div>
        </aside>
    </form>
@endsection
