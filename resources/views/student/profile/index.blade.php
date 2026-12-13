@extends('front.layout')

@section('title', __('student.profile.heading'))

@section('meta_description', __('student.profile.meta_description'))

@section('styles')
    <link href="{{ asset('front/css/profile.css') }}" rel="stylesheet">
@endsection

@section('content')

    @php
        $initials = '';

        foreach (array_slice(preg_split('/\s+/', trim((string) $student->name)), 0, 2) as $word) {
            $initials .= mb_substr($word, 0, 1);
        }

        $initials = mb_strtoupper($initials);
        $joined = $student->created_at ? $student->created_at->translatedFormat('d M Y') : null;
    @endphp

    @include('front.inc.breadcrumb', [
        'heading' => __('student.profile.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('student.crumb_student')],
            ['label' => __('student.profile.crumb')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">

                    @if (session('student_profile_status'))
                        <div class="alert alert-success" role="status">{{ session('student_profile_status') }}</div>
                    @endif

                    @if (session('student_password_status'))
                        <div class="alert alert-success" role="status">{{ session('student_password_status') }}</div>
                    @endif

                    {{-- A field that shows its own message is left out of the box
                         on top, so nothing is said twice. --}}
                    @include('front.inc.errors', ['area' => 'student', 'inline' => ['name', 'email', 'speciality', 'current_password', 'password']])

                    <section class="profile_card profile_identity_card">
                        <span class="profile_avatar" aria-hidden="true">{{ $initials }}</span>

                        <div class="profile_identity">
                            <h2 class="profile_name">{{ $student->name }}</h2>
                            <p class="profile_email">{{ $student->email }}</p>
                            <p class="profile_chips">
                                <span class="profile_chip">{{ __('student.profile.student_role') }}</span>
                                @if ($joined)
                                    <span class="profile_chip">{{ __('student.profile.joined', ['date' => $joined]) }}</span>
                                @endif
                                @if ($student->hasVerifiedEmail())
                                    <span class="profile_chip profile_chip--ok">{{ __('student.profile.email_confirmed') }}</span>
                                @else
                                    <span class="profile_chip profile_chip--pending">{{ __('student.profile.email_unconfirmed') }}</span>
                                @endif
                            </p>
                        </div>
                    </section>

                    <section class="profile_card">
                        <h3 class="profile_card_title">{{ __('student.profile.your_details') }}</h3>
                        <p class="profile_card_sub">{{ __('student.profile.details_hint') }}</p>

                        <form method="post" action="{{ route('student.profile.update') }}">
                            @csrf

                            <div class="form-group">
                                <label for="name">{{ __('student.profile.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input class="form-control @error('name', 'student') is-invalid @enderror" id="name" name="name" type="text"
                                       value="{{ form_old('student', 'name', $student->name) }}" maxlength="191" autocomplete="name"
                                       placeholder="{{ __('placeholders.person_name') }}" aria-required="true"
                                       @error('name', 'student') aria-invalid="true" @enderror required>
                                @error('name', 'student')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('student')->get('name')) }}</div>
                                @enderror
                                <p class="form-hint">{{ __('student.profile.name_hint') }}</p>
                            </div>

                            <div class="form-group">
                                <label for="email">{{ __('student.profile.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input class="form-control @error('email', 'student') is-invalid @enderror" id="email" name="email" type="email"
                                       value="{{ form_old('student', 'email', $student->email) }}" maxlength="191" autocomplete="email"
                                       placeholder="{{ __('placeholders.email') }}" aria-required="true"
                                       @error('email', 'student') aria-invalid="true" @enderror required>
                                @error('email', 'student')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('student')->get('email')) }}</div>
                                @enderror
                                <p class="form-hint">{{ __('student.profile.email_hint') }}</p>
                            </div>

                            <div class="form-group">
                                <label for="speciality">{{ __('student.profile.speciality') }}</label>
                                <input class="form-control @error('speciality', 'student') is-invalid @enderror" id="speciality" name="speciality" type="text"
                                       value="{{ form_old('student', 'speciality', $student->speciality) }}" maxlength="191"
                                       placeholder="{{ __('placeholders.speciality_student') }}"
                                       @error('speciality', 'student') aria-invalid="true" @enderror>
                                @error('speciality', 'student')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('student')->get('speciality')) }}</div>
                                @enderror
                                <p class="form-hint">{{ __('student.profile.speciality_hint') }}</p>
                            </div>

                            <button class="btn_1" type="submit">{{ __('student.profile.save_details') }}</button>
                        </form>
                    </section>

                    <section class="profile_card">
                        <h3 class="profile_card_title">{{ __('student.profile.change_password') }}</h3>
                        <p class="profile_card_sub">{{ __('student.profile.password_note') }}</p>

                        <form method="post" action="{{ route('student.profile.password') }}">
                            @csrf

                            <div class="form-group">
                                <label for="current_password">{{ __('student.profile.current_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <input class="form-control @error('current_password', 'student') is-invalid @enderror" id="current_password"
                                           name="current_password" type="password" autocomplete="current-password"
                                           placeholder="{{ __('placeholders.current_password') }}" aria-required="true"
                                           @error('current_password', 'student') aria-invalid="true" @enderror required>
                                    @include('student.auth.partials.password-toggle', ['target' => 'current_password'])
                                </div>
                                @error('current_password', 'student')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('student')->get('current_password')) }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="password">{{ __('student.profile.new_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <input class="form-control @error('password', 'student') is-invalid @enderror" id="password" name="password"
                                           type="password" minlength="12" autocomplete="new-password"
                                           placeholder="{{ __('placeholders.pw_min12') }}" aria-required="true"
                                           aria-describedby="password-help"
                                           @error('password', 'student') aria-invalid="true" @enderror required>
                                    @include('student.auth.partials.password-toggle', ['target' => 'password'])
                                </div>
                                @error('password', 'student')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->getBag('student')->get('password')) }}</div>
                                @enderror
                                <p class="form-hint" id="password-help">{{ __('student.profile.password_help') }}</p>
                            </div>

                            <div class="form-group">
                                <label for="password_confirmation">{{ __('student.profile.confirm_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                                           minlength="12" autocomplete="new-password" placeholder="{{ __('placeholders.pw_again') }}"
                                           aria-required="true" required>
                                    @include('student.auth.partials.password-toggle', ['target' => 'password_confirmation'])
                                </div>
                            </div>

                            <button class="btn_1" type="submit">{{ __('student.profile.update_password') }}</button>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </section>

    @include('student.partials.password-rules-script')

    @include('student.auth.partials.password-toggle-script')

@endsection
