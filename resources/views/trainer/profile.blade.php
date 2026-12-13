@extends('trainer.layout')
@section('title', 'Trainer profile')
@section('content')
    <section class="hero"><div><p class="eyebrow">{{ __('trainer.profile.eyebrow') }}</p><h1>{{ __('trainer.profile.title') }}</h1><p>{{ __('trainer.profile.intro') }}</p></div></section>
    <div class="profile-grid">
        <section class="card settings" aria-labelledby="details-heading">
            <h2 id="details-heading">{{ __('trainer.profile.details') }}</h2>
            <p class="muted">{{ __('trainer.profile.details_hint') }}</p>
            <form method="post" action="{{ route('trainer.profile.update') }}" enctype="multipart/form-data" class="form-stack">
                @csrf
                @method('PATCH')
                <label for="name">{{ __('trainer.profile.name') }}</label>
                <input id="name" name="name" value="{{ form_old('trainer', 'name', $trainer->name) }}" maxlength="50" autocomplete="name" required @error('name', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.person_name') }}">
                <label for="speciality">{{ __('trainer.profile.speciality') }}</label>
                <input id="speciality" name="speciality" value="{{ form_old('trainer', 'speciality', $trainer->speciality) }}" maxlength="50" required @error('speciality', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.category_name_lower') }}">
                <label for="phone">{{ __('trainer.profile.phone') }}</label>
                <input id="phone" name="phone" type="tel" value="{{ form_old('trainer', 'phone', $trainer->phone) }}" maxlength="20" autocomplete="tel" @error('phone', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.phone') }}">
                <label for="photo">{{ __('trainer.profile.photo') }}</label>
                @include('shared.photo', [
                    'photo' => $trainer->img,
                    'name' => $trainer->name,
                    'class' => 'profile-photo',
                    'width' => 76,
                    'height' => 76,
                ])
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png" aria-describedby="photo-hint" @error('photo', 'trainer') aria-invalid="true" @enderror>
                <span class="field-hint" id="photo-hint">{{ __('trainer.profile.photo_hint') }}</span>
                <button type="submit" class="button button-primary">{{ __('trainer.profile.save') }}</button>
            </form>
        </section>
        <section class="card settings" aria-labelledby="password-heading">
            <h2 id="password-heading">{{ __('trainer.profile.security') }}</h2>
            <p class="muted">{{ __('trainer.profile.email') }}<bdi>{{ $trainer->email }}</bdi>{{ __('trainer.profile.email_hint') }}</p>
            <form method="post" action="{{ route('trainer.profile.password') }}" class="form-stack">
                @csrf
                <label for="current_password">{{ __('trainer.profile.current_password') }}</label>
                <input id="current_password" name="current_password" type="password" maxlength="72" autocomplete="current-password" required @error('current_password', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.current_password') }}">
                @include('trainer.partials.new-password')
                <button type="submit" class="button button-primary">{{ __('trainer.profile.change_password') }}</button>
            </form>
        </section>
    </div>
@endsection
