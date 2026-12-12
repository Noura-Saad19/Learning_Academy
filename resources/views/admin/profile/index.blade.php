@extends('admin.layout')

@push('styles')
    <link href="{{ asset('admin/css/profile.css') }}" rel="stylesheet">
@endpush

@section('content')
@php view()->share('inlineErrors', ['username','email','current_password','password']); @endphp

    @php
        $displayName = $admin->username ?: 'Admin';

        $initials = '';

        foreach (array_slice(preg_split('/\s+/', trim($displayName)), 0, 2) as $word) {
            $initials .= mb_substr($word, 0, 1);
        }

        $initials = mb_strtoupper($initials);
        $joined = $admin->created_at ? $admin->created_at->format('d M Y') : null;
    @endphp

    <div class="page-head">
        <div>
            <h1>Profile</h1>
            <p class="page-sub">Your account, and everything it manages in the dashboard.</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.home') }}">Back to dashboard</a>
    </div>

    <div class="profile-grid">
        <div class="profile-column">

            <section class="profile-hero">
                <span class="profile-avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="profile-identity">
                    <h2>{{ $displayName }}</h2>
                    <p class="profile-email">{{ $admin->email }}</p>
                    <p class="profile-meta">
                        <span class="profile-role">Administrator</span>
                        @if ($joined)
                            <span class="profile-chip">Joined {{ $joined }}</span>
                        @endif
                        <span class="profile-chip">Full dashboard access</span>
                    </p>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>Your details</h2>
                </div>

                <div class="panel-body profile-panel-body">
                    @if (session('profile_status'))
                        <div class="alert alert-success" role="status">{{ session('profile_status') }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.profile.update') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="username">Name <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control @error('username') is-invalid @enderror" id="username" name="username"
                                   type="text" value="{{ old('username', $admin->username) }}" maxlength="191"
                                   autocomplete="name" aria-required="true"
                                   @error('username') aria-invalid="true" @enderror required>
                            @error('username')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('username')) }}</div>
                            @enderror
                            <p class="form-hint">The name the sidebar and the top bar show.</p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                   type="email" value="{{ old('email', $admin->email) }}" maxlength="191"
                                   autocomplete="email" aria-required="true"
                                   @error('email') aria-invalid="true" @enderror required>
                            @error('email')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('email')) }}</div>
                            @enderror
                            <p class="form-hint">The address you sign in with.</p>
                        </div>

                        <button class="btn btn-primary" type="submit">Save details</button>
                    </form>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>Change password</h2>
                </div>

                <div class="panel-body profile-panel-body">
                    @if (session('password_status'))
                        <div class="alert alert-success" role="status">{{ session('password_status') }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.profile.password') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="current_password">Current password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control @error('current_password') is-invalid @enderror" id="current_password"
                                       name="current_password" type="password" autocomplete="current-password"
                                       aria-required="true"
                                       @error('current_password') aria-invalid="true" @enderror required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'current_password'])
                            </div>
                            @error('current_password')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('current_password')) }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">New password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control @error('password') is-invalid @enderror" id="password"
                                       name="password" type="password" minlength="8" autocomplete="new-password"
                                       aria-required="true" aria-describedby="password-help"
                                       @error('password') aria-invalid="true" @enderror required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'password'])
                            </div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('password')) }}</div>
                            @enderror
                            <p class="form-hint" id="password-help">
                                At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">Confirm new password <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                       type="password" minlength="8" autocomplete="new-password" aria-required="true" required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                        </div>

                        <button class="btn btn-primary" type="submit">Update password</button>
                    </form>
                </div>
            </section>
        </div>

        <aside class="profile-side">
            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>What this account manages</h2>
                </div>

                <div class="panel-body manage-body">
                    <a class="manage-row" href="{{ route('admin.students.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-navy">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                            </span>
                            Students
                        </span>
                        <span class="manage-count">{{ $students_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.courses.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-coral">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                            </span>
                            Courses
                        </span>
                        <span class="manage-count">{{ $courses_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.trainers.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            Trainers
                        </span>
                        <span class="manage-count">{{ $trainers_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.cats.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-amber">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            </span>
                            Categories
                        </span>
                        <span class="manage-count">{{ $categories_count }}</span>
                    </a>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>Account</h2>
                </div>

                <div class="panel-body account-body">
                    <p class="account-row"><span>Role</span><strong>Administrator</strong></p>
                    <p class="account-row"><span>Joined</span><strong>{{ $joined ?: 'Unknown' }}</strong></p>
                    <p class="account-row"><span>Account ID</span><strong>#{{ $admin->getKey() }}</strong></p>
                    <p class="account-note">This is the only dashboard account. Keep its password to yourself.</p>
                </div>
            </section>
        </aside>
    </div>

    @include('admin.profile.partials.password-toggle-script')

@endsection
