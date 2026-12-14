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
    <form class="form-split" method="post" action="{{route('admin.students.update')}}" enctype="multipart/form-data">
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
            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.students.current_image') }}</h2>

                @php($studentPhotoExists = $students->img && is_file(public_path('uploads/students/'.$students->img)))
                <div class="image-preview" data-image-preview>
                    {{-- the frame keeps its image element for the preview script; a
                         missing file leaves it empty and shows the words instead --}}
                    <img src="{{ $studentPhotoExists ? asset('uploads/students/'.$students->img) : '' }}"
                         alt="{{ $students->name }}" data-image-preview-img @if(! $studentPhotoExists) hidden @endif>
                    <span class="image-preview-empty" data-image-preview-empty @if($studentPhotoExists) hidden @endif>{{ __('common.no_photo') }}</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="img">{{ __('admin.students.replace_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input type="file" name="img" id="img" class="form-control @error('img') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help img-error"
                           data-image-preview-input>
                    <small class="form-text text-muted" id="img-help">{{ __('admin.students.keep_image') }}</small>
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_img" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_img" id="remove_img" value="1"
                               @if(old('remove_img')) checked @endif>
                        <label class="form-check-label" for="remove_img">{{ __('admin.students.remove_image') }}</label>
                        <p class="form-text mb-0">{{ __('admin.students.remove_image_hint') }}</p>
                    </div>
                    <div class="invalid-feedback" id="img-error">@error('img'){{ implode(' ', $errors->get('img')) }}@enderror</div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.students.submit') }}</button>
                <a class="btn btn-outline-primary" href="{{route('admin.students.index')}}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>

    {{-- The link that gives this account its first password. Only for a student
         who has none: an account with a password resets it from the login page. --}}
    @unless ($students->hasPassword())
        <section class="panel mt-3">
            <div class="panel-head">
                <h2>{{ __('admin.students.password_link_title') }}</h2>
            </div>
            <div class="p-3">
                <p class="mb-3">{{ __('admin.students.password_link_body') }}</p>
                <form method="POST" action="{{ route('admin.students.passwordLink', $students->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">{{ __('admin.students.password_link_send') }}</button>
                </form>
            </div>
        </section>
    @endunless
@endsection
