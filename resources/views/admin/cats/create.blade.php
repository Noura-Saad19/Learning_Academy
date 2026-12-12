@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>Categories / Add New</h6>
        <a class="btn btn-primary" href="{{route('admin.cats.index')}}">Back</a>
    </div>

    <form method="post" action="{{route('admin.cats.store')}}">
        @csrf
        <p class="form-note">All fields are required.</p>

        <div class="mb-3">
            <label class="form-label" for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{old('name')}}" maxlength="20" aria-required="true" required
                   aria-describedby="name-error">
            <div class="invalid-feedback" id="name-error">@error('name'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">Submit</button>
    </form>
@endsection
