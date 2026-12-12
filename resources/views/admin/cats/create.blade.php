@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.cats.create_title') }}</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.cats.store')}}">
        @csrf

        <div class="form-main">
            <p class="form-note">{{ __('common.all_fields_required') }}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.cats.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.category_name') }}" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name')}}" maxlength="20" aria-required="true" required
                       aria-describedby="name-error">
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.cats.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.cats.index')}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>
@endsection
