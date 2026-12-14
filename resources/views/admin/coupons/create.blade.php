@extends('admin.layout')

@php
    // The fields print their own messages, so the page does not repeat them at
    // the top.
    view()->share('inlineErrors', ['code', 'type', 'value', 'course_id', 'max_uses', 'starts_at', 'expires_at']);
@endphp

@section('content')
    @include('admin.inc.breadcrumb', ['trail' => [
        ['label' => __('admin.coupons.title'), 'url' => route('admin.coupons.index')],
        ['label' => __('admin.coupons.new_title')],
    ]])

    <div class="page-head">
        <div>
            <h1>{{ __('admin.coupons.new_title') }}</h1>
            <p class="page-sub">{{ __('admin.coupons.new_subtitle') }}</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.coupons.index') }}">{{ __('admin.coupons.back') }}</a>
    </div>

    <form class="form-split" method="POST" action="{{ route('admin.coupons.store') }}">
        @csrf

        <div class="form-main">
            <p class="form-note">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

            <h2 class="form-block-title">{{ __('admin.coupons.block_code') }}</h2>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="code">{{ __('admin.coupons.code') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" type="text"
                           dir="ltr" value="{{ old('code') }}" maxlength="{{ \App\Models\Coupon::CODE_MAX }}"
                           autocomplete="off" autocapitalize="characters" spellcheck="false"
                           aria-required="true" aria-describedby="code-hint code-error" required>
                    <p class="form-hint" id="code-hint">{{ __('admin.coupons.code_hint') }}</p>
                    <div class="invalid-feedback" id="code-error">@error('code'){{ implode(' ', $errors->get('code')) }}@enderror</div>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="type">{{ __('admin.coupons.type') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type"
                            aria-required="true" aria-describedby="type-error" required>
                        <option value="{{ \App\Models\Coupon::TYPE_PERCENT }}" @if (old('type', \App\Models\Coupon::TYPE_PERCENT) === \App\Models\Coupon::TYPE_PERCENT) selected @endif>
                            {{ __('admin.coupons.type_percent') }}
                        </option>
                        <option value="{{ \App\Models\Coupon::TYPE_FIXED }}" @if (old('type') === \App\Models\Coupon::TYPE_FIXED) selected @endif>
                            {{ __('admin.coupons.type_fixed') }}
                        </option>
                    </select>
                    <div class="invalid-feedback" id="type-error">@error('type'){{ implode(' ', $errors->get('type')) }}@enderror</div>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="value">{{ __('admin.coupons.value') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('value') is-invalid @enderror" id="value" name="value" type="number"
                           inputmode="numeric" min="1" step="1" value="{{ old('value') }}"
                           aria-required="true" aria-describedby="value-hint value-error" required>
                    <p class="form-hint" id="value-hint">{{ __('admin.coupons.value_hint') }}</p>
                    <div class="invalid-feedback" id="value-error">@error('value'){{ implode(' ', $errors->get('value')) }}@enderror</div>
                </div>
            </div>

            <h2 class="form-block-title">{{ __('admin.coupons.block_where') }}</h2>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="course_id">{{ __('admin.coupons.course') }}</label>
                    <select data-searchable data-search-url="{{ route('admin.search.courses') }}" class="form-select @error('course_id') is-invalid @enderror" id="course_id" name="course_id"
                            aria-describedby="course-hint course-error">
                        <option value="">{{ __('admin.coupons.all_courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @if ((string) old('course_id') === (string) $course->id) selected @endif>{{ $course->name }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint" id="course-hint">{{ __('admin.coupons.course_hint') }}</p>
                    <div class="invalid-feedback" id="course-error">@error('course_id'){{ implode(' ', $errors->get('course_id')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="max_uses">{{ __('admin.coupons.max_uses') }}</label>
                    <input class="form-control @error('max_uses') is-invalid @enderror" id="max_uses" name="max_uses" type="number"
                           inputmode="numeric" min="1" step="1" value="{{ old('max_uses') }}"
                           aria-describedby="max-uses-hint max-uses-error">
                    <p class="form-hint" id="max-uses-hint">{{ __('admin.coupons.max_uses_hint') }}</p>
                    <div class="invalid-feedback" id="max-uses-error">@error('max_uses'){{ implode(' ', $errors->get('max_uses')) }}@enderror</div>
                </div>
            </div>

            <h2 class="form-block-title">{{ __('admin.coupons.block_when') }}</h2>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="starts_at">{{ __('admin.coupons.starts_at') }}</label>
                    <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date"
                           value="{{ old('starts_at') }}" aria-describedby="starts-hint starts-error">
                    <p class="form-hint" id="starts-hint">{{ __('admin.coupons.starts_at_hint') }}</p>
                    <div class="invalid-feedback" id="starts-error">@error('starts_at'){{ implode(' ', $errors->get('starts_at')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="expires_at">{{ __('admin.coupons.expires_at') }}</label>
                    <input class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" type="date"
                           value="{{ old('expires_at') }}" aria-describedby="expires-hint expires-error">
                    <p class="form-hint" id="expires-hint">{{ __('admin.coupons.expires_at_hint') }}</p>
                    <div class="invalid-feedback" id="expires-error">@error('expires_at'){{ implode(' ', $errors->get('expires_at')) }}@enderror</div>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1"
                               @if (old('is_active', true)) checked @endif>
                        <label class="form-check-label" for="is_active">{{ __('admin.coupons.active') }}</label>
                    </div>
                    <p class="form-hint">{{ __('admin.coupons.active_hint') }}</p>
                </div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-block">
                <h2 class="form-block-title">{{ __('admin.coupons.side_title') }}</h2>
                <p class="form-hint">{{ __('admin.coupons.side_body') }}</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.coupons.save') }}</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.coupons.index') }}">{{ __('common.cancel') }}</a>
            </div>
        </aside>
    </form>
@endsection
