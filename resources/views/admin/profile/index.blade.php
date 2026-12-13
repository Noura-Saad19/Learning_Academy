@extends('admin.layout')

@push('styles')
    <link href="{{ asset('admin/css/profile.css') }}" rel="stylesheet">
@endpush

@section('content')
@php view()->share('inlineErrors', ['username','email','current_password','password']); @endphp

    @php
        $displayName = $admin->username ?: __('admin.profile.administrator');

        $initials = '';

        foreach (array_slice(preg_split('/\s+/', trim($displayName)), 0, 2) as $word) {
            $initials .= mb_substr($word, 0, 1);
        }

        $initials = mb_strtoupper($initials);
        $joined = $admin->created_at ? $admin->created_at->translatedFormat('d M Y') : null;
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.profile.title') }}</h1>
            <p class="page-sub">{{ __('admin.profile.subtitle') }}</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.home') }}">{{ __('admin.profile.back') }}</a>
    </div>

    <div class="profile-grid">
        <div class="profile-column">

            <section class="profile-hero">
                <span class="profile-avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="profile-identity">
                    <h2>{{ $displayName }}</h2>
                    <p class="profile-email">{{ $admin->email }}</p>
                    <p class="profile-meta">
                        <span class="profile-role">{{ __('admin.profile.administrator') }}</span>
                        @if ($joined)
                            <span class="profile-chip">{{ __('admin.profile.joined', ['date' => $joined]) }}</span>
                        @endif
                        <span class="profile-chip">{{ __('admin.profile.full_access') }}</span>
                    </p>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>{{ __('admin.profile.your_details') }}</h2>
                </div>

                <div class="panel-body profile-panel-body">
                    @if (session('admin_profile_status'))
                        <div class="alert alert-success" role="status">{{ session('admin_profile_status') }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.profile.update') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="username">{{ __('admin.profile.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control @error('username', 'admin') is-invalid @enderror" id="username" placeholder="{{ __('placeholders.username') }}" name="username"
                                   type="text" value="{{ form_old('admin', 'username', $admin->username) }}" maxlength="191"
                                   autocomplete="name" aria-required="true"
                                   @error('username', 'admin') aria-invalid="true" @enderror required>
                            @error('username', 'admin')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('admin')->get('username')) }}</div>
                            @enderror
                            <p class="form-hint">{{ __('admin.profile.name_hint') }}</p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('admin.profile.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="form-control @error('email', 'admin') is-invalid @enderror" id="email" placeholder="{{ __('placeholders.email') }}" name="email"
                                   type="email" value="{{ form_old('admin', 'email', $admin->email) }}" maxlength="191"
                                   autocomplete="email" aria-required="true"
                                   @error('email', 'admin') aria-invalid="true" @enderror required>
                            @error('email', 'admin')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('admin')->get('email')) }}</div>
                            @enderror
                            <p class="form-hint">{{ __('admin.profile.email_hint') }}</p>
                        </div>

                        <button class="btn btn-primary" type="submit">{{ __('admin.profile.save_details') }}</button>
                    </form>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>{{ __('admin.profile.change_password') }}</h2>
                </div>

                <div class="panel-body profile-panel-body">
                    @if (session('admin_password_status'))
                        <div class="alert alert-success" role="status">{{ session('admin_password_status') }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.profile.password') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="current_password">{{ __('admin.profile.current_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control @error('current_password', 'admin') is-invalid @enderror" id="current_password"
                                       name="current_password" placeholder="{{ __('placeholders.current_password') }}" type="password" autocomplete="current-password"
                                       aria-required="true"
                                       @error('current_password', 'admin') aria-invalid="true" @enderror required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'current_password'])
                            </div>
                            @error('current_password', 'admin')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('admin')->get('current_password')) }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">{{ __('admin.profile.new_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control @error('password', 'admin') is-invalid @enderror" id="password"
                                       name="password" placeholder="{{ __('placeholders.pw_min12') }}" type="password" minlength="12" autocomplete="new-password"
                                       aria-required="true" aria-describedby="password-help"
                                       @error('password', 'admin') aria-invalid="true" @enderror required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'password'])
                            </div>
                            @error('password', 'admin')
                                <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('admin')->get('password')) }}</div>
                            @enderror
                            <p class="form-hint" id="password-help">
                                {{ __('admin.profile.password_help') }}
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">{{ __('admin.profile.confirm_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input class="form-control" id="password_confirmation" name="password_confirmation" placeholder="{{ __('placeholders.pw_again') }}"
                                       type="password" minlength="12" autocomplete="new-password" aria-required="true" required>
                                @include('admin.profile.partials.password-toggle', ['target' => 'password_confirmation'])
                            </div>
                        </div>

                        <button class="btn btn-primary" type="submit">{{ __('admin.profile.update_password') }}</button>
                    </form>
                </div>
            </section>
        </div>

        <aside class="profile-side">
            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>{{ __('admin.profile.manages') }}</h2>
                </div>

                <div class="panel-body manage-body">
                    <a class="manage-row" href="{{ route('admin.students.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-navy">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                            </span>
                            {{ __('admin.dashboard.students') }}
                        </span>
                        <span class="manage-count">{{ $students_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.courses.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-coral">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                            </span>
                            {{ __('admin.dashboard.courses') }}
                        </span>
                        <span class="manage-count">{{ $courses_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.trainers.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            {{ __('admin.dashboard.trainers') }}
                        </span>
                        <span class="manage-count">{{ $trainers_count }}</span>
                    </a>

                    <a class="manage-row" href="{{ route('admin.cats.index') }}">
                        <span class="manage-label">
                            <span class="manage-icon tint-amber">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            </span>
                            {{ __('admin.dashboard.categories') }}
                        </span>
                        <span class="manage-count">{{ $categories_count }}</span>
                    </a>
                </div>
            </section>

            <section class="panel profile-panel">
                <div class="panel-head">
                    <h2>{{ __('admin.profile.account') }}</h2>
                </div>

                <div class="panel-body account-body">
                    <p class="account-row"><span>{{ __('admin.profile.role') }}</span><strong>{{ __('admin.profile.administrator') }}</strong></p>
                    <p class="account-row"><span>{{ __('admin.profile.joined_label') }}</span><strong>{{ \App\Support\EmptyValue::of($joined) }}</strong></p>
                    <p class="account-row"><span>{{ __('admin.profile.account_id') }}</span><strong>#{{ $admin->getKey() }}</strong></p>
                    <p class="account-note">{{ __('admin.profile.keep_password') }}</p>
                </div>
            </section>
        </aside>
    </div>

    @include('admin.profile.partials.password-toggle-script')

@endsection
