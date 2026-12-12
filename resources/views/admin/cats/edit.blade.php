@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>Categories / Edit /{{$cat->name}}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.cats.update')}}">
        @csrf
        <input type="hidden" name="id" value="{{$cat->id}}">

        <div class="form-main">
            <p class="form-note">All fields are required.</p>

            <div class="mb-3">
                <label class="form-label" for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $cat->name)}}" maxlength="20" aria-required="true" required
                       aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit</button>
                <a class="btn btn-outline-primary" href="{{route('admin.cats.index')}}">Cancel</a>
            </div>
        </aside>
    </form>
@endsection
