@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.reasons.edit_title') }}</h1>
            <p class="page-sub">{{ __('admin.reasons.subtitle') }}</p>
        </div>
    </div>

    <section class="panel">
        <form method="POST" action="{{ route('admin.reasons.update', $reason->id) }}" class="p-3">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="text_en">{{ __('admin.reasons.text_en') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('text_en') is-invalid @enderror" id="text_en" name="text_en"
                           value="{{ old('text_en', $reason->text_en) }}" maxlength="255" required>
                    @error('text_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="text_ar">{{ __('admin.reasons.text_ar') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('text_ar') is-invalid @enderror" id="text_ar" name="text_ar" dir="rtl"
                           value="{{ old('text_ar', $reason->text_ar) }}" maxlength="255" required>
                    @error('text_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" type="submit">{{ __('admin.reasons.save') }}</button>
                </div>
            </div>
            <a class="d-inline-block mt-3" href="{{ route('admin.reasons.index') }}">{{ __('admin.reasons.back') }}</a>
        </form>
    </section>
@endsection
