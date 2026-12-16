@extends('trainer.layout')
@section('title', __('trainer.coupons.create_title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.coupons.index') }}">{{ __('trainer.coupons.back') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.coupons.eyebrow') }}</p>
            <h1>{{ __('trainer.coupons.create_title') }}</h1>
            <p>{{ __('trainer.coupons.intro') }}</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="card" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($courses->isEmpty())
        <div class="card">
            <div class="empty">
                <h3>{{ __('trainer.coupons.no_courses_title') }}</h3>
                <p>{{ __('trainer.coupons.no_courses') }}</p>
            </div>
        </div>
    @else
        {{-- .settings is the padding and the field spacing the course and lesson
         forms already carry: without it every field sat flush against the
         card's border. --}}
        <form class="card settings form-stack" method="post" action="{{ route('trainer.coupons.store') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="code">{{ __('trainer.coupons.code') }}</label>
                <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" type="text"
                       dir="ltr" value="{{ old('code') }}" maxlength="60" aria-describedby="code-hint code-error">
                <p class="field-hint" id="code-hint">{{ __('trainer.coupons.code_hint') }}</p>
                <div class="field-error" id="code-error">@error('code'){{ implode(' ', $errors->get('code')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="type">{{ __('trainer.coupons.type') }}</label>
                <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                    @foreach (\App\Models\Coupon::TYPES as $type)
                        <option value="{{ $type }}" @if (old('type') === $type) selected @endif>{{ __('trainer.coupons.types.'.$type) }}</option>
                    @endforeach
                </select>
                <div class="field-error" id="type-error">@error('type'){{ implode(' ', $errors->get('type')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="value">{{ __('trainer.coupons.value') }}</label>
                <input class="form-control @error('value') is-invalid @enderror" id="value" name="value" type="number"
                       min="1" value="{{ old('value') }}" aria-describedby="value-hint value-error">
                <p class="field-hint" id="value-hint">{{ __('trainer.coupons.value_hint') }}</p>
                <div class="field-error" id="value-error">@error('value'){{ implode(' ', $errors->get('value')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="course_id">{{ __('trainer.coupons.course') }}</label>
                <select class="form-select @error('course_id') is-invalid @enderror" id="course_id" name="course_id"
                        aria-describedby="course_id-hint course_id-error">
                    <option value="">{{ __('trainer.coupons.all_courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @if ((string) old('course_id') === (string) $course->id) selected @endif>{{ $course->displayName() }}</option>
                    @endforeach
                </select>
                <p class="field-hint" id="course_id-hint">{{ __('trainer.coupons.course_hint') }}</p>
                <div class="field-error" id="course_id-error">@error('course_id'){{ implode(' ', $errors->get('course_id')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="max_uses">{{ __('trainer.coupons.max_uses') }}</label>
                <input class="form-control @error('max_uses') is-invalid @enderror" id="max_uses" name="max_uses" type="number"
                       min="1" value="{{ old('max_uses') }}" aria-describedby="max_uses-hint max_uses-error">
                <p class="field-hint" id="max_uses-hint">{{ __('trainer.coupons.max_uses_hint') }}</p>
                <div class="field-error" id="max_uses-error">@error('max_uses'){{ implode(' ', $errors->get('max_uses')) }}@enderror</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="expires_at">{{ __('trainer.coupons.expires_at') }}</label>
                <input class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" type="date"
                       value="{{ old('expires_at') }}" aria-describedby="expires_at-hint expires_at-error">
                <p class="field-hint" id="expires_at-hint">{{ __('trainer.coupons.expires_at_hint') }}</p>
                <div class="field-error" id="expires_at-error">@error('expires_at'){{ implode(' ', $errors->get('expires_at')) }}@enderror</div>
            </div>

            <div class="form-actions">
                <button class="button button-primary" type="submit">{{ __('trainer.coupons.save') }}</button>
            </div>
        </form>
    @endif
@endsection
