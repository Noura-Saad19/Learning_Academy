@extends('trainer.layout')
@section('title', 'Trainer profile')
@section('content')
    <section class="hero"><div><p class="eyebrow">ACCOUNT SETTINGS</p><h1>Trainer profile</h1><p>Manage what the academy displays and how you sign in.</p></div></section>
    <div class="profile-grid">
        <section class="card settings" aria-labelledby="details-heading">
            <h2 id="details-heading">Profile details</h2>
            <p class="muted">Your name, speciality, and photo may appear on the course catalog.</p>
            <form method="post" action="{{ route('trainer.profile.update') }}" enctype="multipart/form-data" class="form-stack">
                @csrf
                @method('PATCH')
                <label for="name">Name</label>
                <input id="name" name="name" placeholder="e.g. Sara Ahmed" value="{{ old('name', $trainer->name) }}" maxlength="50" autocomplete="name" required @error('name') aria-invalid="true" @enderror>
                <label for="speciality">Speciality</label>
                <input id="speciality" name="speciality" placeholder="e.g. Web development" value="{{ old('speciality', $trainer->speciality) }}" maxlength="50" required @error('speciality') aria-invalid="true" @enderror>
                <label for="phone">Phone (optional)</label>
                <input id="phone" name="phone" placeholder="e.g. 01012345678" type="tel" value="{{ old('phone', $trainer->phone) }}" maxlength="20" autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
                <label for="photo">Profile photo</label>
                @if($trainer->img)
                    <img class="profile-photo" src="{{ asset('uploads/trainers/'.rawurlencode($trainer->img)) }}" alt="Current profile photo" width="76" height="76">
                @endif
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png" aria-describedby="photo-hint" @error('photo') aria-invalid="true" @enderror>
                <span class="field-hint" id="photo-hint">JPEG or PNG, up to 2 MB and 2048 × 2048. Leave blank to keep your current photo.</span>
                <button type="submit" class="button button-primary">Save profile</button>
            </form>
        </section>
        <section class="card settings" aria-labelledby="password-heading">
            <h2 id="password-heading">Sign-in security</h2>
            <p class="muted">Sign-in email: <bdi>{{ $trainer->email }}</bdi>. Contact the academy if it needs to change.</p>
            <form method="post" action="{{ route('trainer.profile.password') }}" class="form-stack">
                @csrf
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" placeholder="Your current password" type="password" maxlength="72" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror>
                @include('trainer.partials.new-password')
                <button type="submit" class="button button-primary">Change password</button>
            </form>
        </section>
    </div>
@endsection
