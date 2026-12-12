@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.edit_title', ['name' => $students->name]) }}</h6>
        <a class="btn btn-primary" href="{{route('admin.students.index')}}">{{ __('admin.students.back') }}</a>
    </div>

    {{-- the edit form posts to the update route, which reads the id from the
         hidden field below; it used to post to store and create a second row --}}
    <form method="post" action="{{route('admin.students.update')}}">
        @csrf
        <input type="hidden" name="id" value="{{$students->id}}">
        <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

        <div class="mb-3">
            <label class="form-label" for="name">{{ __('admin.students.name') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{old('name', $students->name)}}" maxlength="50" autocomplete="name"
                   aria-describedby="name-error">
            <div class="invalid-feedback" id="name-error">@error('name'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">{{ __('admin.students.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{old('email', $students->email)}}" maxlength="50" autocomplete="email"
                   aria-required="true" required aria-describedby="email-error">
            <div class="invalid-feedback" id="email-error">@error('email'){{$message}}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="speciality">{{ __('admin.students.speciality') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
            <input type="text" name="speciality" id="speciality" class="form-control @error('speciality') is-invalid @enderror"
                   value="{{old('speciality', $students->speciality)}}" maxlength="20" aria-describedby="speciality-error">
            <div class="invalid-feedback" id="speciality-error">@error('speciality'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('admin.students.submit') }}</button>
    </form>
@endsection
