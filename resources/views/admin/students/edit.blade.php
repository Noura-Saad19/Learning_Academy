@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['name','email','speciality','phone']); @endphp
    @include('admin.inc.breadcrumb', ['trail' => [
        ['label' => __('admin.students.title'), 'url' => route('admin.students.index')],
        ['label' => __('admin.students.edit_title', ['name' => $students->name])],
    ]])

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.edit_title', ['name' => $students->name]) }}</h6>
    </div>

    {{-- the edit form posts to the update route, which reads the id from the
         hidden field below; it used to post to store and create a second row --}}
    <form class="form-split" method="post" action="{{route('admin.students.update')}}">
        @csrf
        <input type="hidden" name="id" value="{{$students->id}}">

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('admin.students.name') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="text" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" class="form-control @error('name') is-invalid @enderror"
                       value="{{old('name', $students->name)}}" maxlength="50" autocomplete="name"
                       aria-describedby="name-help name-error">
                <small class="form-text text-muted" id="name-help">{{ __('admin.students.name_keep') }}</small>
                <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">{{ __('admin.students.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input type="email" name="email" id="email" placeholder="{{ __('placeholders.email') }}" class="form-control @error('email') is-invalid @enderror"
                       value="{{old('email', $students->email)}}" maxlength="50" autocomplete="email"
                       aria-required="true" required aria-describedby="email-error">
                <div class="invalid-feedback" id="email-error">@error('email'){{ implode(' ', $errors->get('email')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">{{ __('admin.students.phone') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="tel" name="phone" id="phone" placeholder="{{ __('placeholders.phone') }}" class="form-control @error('phone') is-invalid @enderror"
                       value="{{old('phone', $students->phone)}}" maxlength="20" autocomplete="tel" inputmode="tel"
                       aria-describedby="phone-help phone-error">
                <small class="form-text text-muted" id="phone-help">{{ __('admin.students.phone_help') }}</small>
                <div class="invalid-feedback" id="phone-error">@error('phone'){{ implode(' ', $errors->get('phone')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="speciality">{{ __('admin.students.speciality') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                <input type="text" name="speciality" id="speciality" placeholder="{{ __('placeholders.speciality_student') }}" class="form-control @error('speciality') is-invalid @enderror"
                       value="{{old('speciality', $students->speciality)}}" maxlength="20" aria-describedby="speciality-error">
                <div class="invalid-feedback" id="speciality-error">@error('speciality'){{ implode(' ', $errors->get('speciality')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.students.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.students.index')}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>
@endsection
