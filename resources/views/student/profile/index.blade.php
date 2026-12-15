@extends('front.layout')

@section('title', __('student.profile.heading'))

@section('meta_description', __('student.profile.meta_description', ['academy' => \App\Support\Academy::name()]))

@section('styles')
    <link href="{{ \App\Support\Asset::url('front/css/profile.css') }}" rel="stylesheet">
    {{-- The frame the photo field fills in, the same one the admin's forms use. --}}
    <link href="{{ \App\Support\Asset::url('css/image-preview.css') }}" rel="stylesheet">
@endsection

@section('content')

    @php
        $joined = $student->created_at ? $student->created_at->translatedFormat('d M Y') : null;
    @endphp

    @include('student.partials.breadcrumb', [
        'heading' => __('student.profile.heading'),
        'crumbs' => [
            ['label' => __('student.profile.crumb')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">

                    @if (session('profile_status'))
                        <div class="alert alert-success" role="status">{{ session('profile_status') }}</div>
                    @endif

                    @if (session('password_status'))
                        <div class="alert alert-success" role="status">{{ session('password_status') }}</div>
                    @endif

                    {{-- A field that shows its own message is left out of the box
                         on top, so nothing is said twice. --}}
                    @include('front.inc.errors', ['inline' => ['name', 'email', 'speciality', 'img', 'current_password', 'password']])

                    <section class="profile_card profile_identity_card">
                        @include('shared.photo', [
                            'photo' => $student->img,
                            'name' => $student->name,
                            'directory' => 'students',
                            'class' => 'profile_avatar',
                            'decorative' => true,
                        ])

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
                        <h3 class="profile_card_title">{{ __('student.profile.photo_heading') }}</h3>
                        <p class="profile_card_sub">{{ __('student.profile.photo_hint') }}</p>

                        <form class="profile_photo_form" method="post" action="{{ route('student.profile.photo') }}" enctype="multipart/form-data">
                            @csrf

                            @php($studentPhotoExists = $student->img && is_file(public_path('uploads/students/'.$student->img)))
                            <div class="form-group">
                                {{-- The photo that is saved now, and the one just chosen
                                     in its place (shared/image-preview-script). Without
                                     JavaScript the frame only shows what is saved. --}}
                                <div class="image-preview" data-image-preview>
                                    <img src="{{ $studentPhotoExists ? asset('uploads/students/'.$student->img) : '' }}"
                                         alt="{{ $student->name }}" data-image-preview-img @if(! $studentPhotoExists) hidden @endif>
                                    <span class="image-preview-empty" data-image-preview-empty @if($studentPhotoExists) hidden @endif>{{ __('common.no_photo') }}</span>
                                </div>

                                <label for="img">{{ __('student.profile.photo') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                                <input class="form-control @error('img') is-invalid @enderror" id="img" name="img" type="file"
                                       accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="img-help"
                                       data-image-preview-input
                                       @error('img') aria-invalid="true" @enderror>
                                @error('img')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('img')) }}</div>
                                @enderror
                                <p class="form-hint" id="img-help">{{ __('student.profile.photo_keep') }}</p>
                            </div>

                            <div class="form-group">
                                <div class="form-check">
                                    <input type="hidden" name="remove_img" value="0">
                                    <input class="form-check-input" type="checkbox" name="remove_img" id="remove_img" value="1"
                                           @if(old('remove_img')) checked @endif>
                                    <label class="form-check-label" for="remove_img">{{ __('student.profile.remove_photo') }}</label>
                                </div>
                                <p class="form-hint">{{ __('student.profile.remove_photo_hint') }}</p>
                            </div>

                            <button class="btn_1" type="submit">{{ __('student.profile.save_photo') }}</button>
                        </form>
                    </section>

                    <section class="profile_card">
                        <h3 class="profile_card_title">{{ __('student.profile.your_details') }}</h3>
                        <p class="profile_card_sub">{{ __('student.profile.details_hint') }}</p>

                        <form method="post" action="{{ route('student.profile.update') }}">
                            @csrf

                            <div class="form-group">
                                <label for="name">{{ __('student.profile.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text"
                                       value="{{ old('name', $student->name) }}" maxlength="191" autocomplete="name"
                                       placeholder="{{ __('placeholders.person_name') }}" aria-required="true"
                                       @error('name') aria-invalid="true" @enderror required>
                                @error('name')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('name')) }}</div>
                                @enderror
                                <p class="form-hint">{{ __('student.profile.name_hint') }}</p>
                            </div>

                            <div class="form-group">
                                <label for="email">{{ __('student.profile.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                                       value="{{ old('email', $student->email) }}" maxlength="191" autocomplete="email"
                                       placeholder="{{ __('placeholders.email') }}" aria-required="true"
                                       @error('email') aria-invalid="true" @enderror required>
                                @error('email')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('email')) }}</div>
                                @enderror
                                <p class="form-hint">{{ __('student.profile.email_hint') }}</p>
                            </div>

                            <div class="form-group">
                                <label for="speciality">{{ __('student.profile.speciality') }}</label>
                                <input class="form-control @error('speciality') is-invalid @enderror" id="speciality" name="speciality" type="text"
                                       value="{{ old('speciality', $student->speciality) }}" maxlength="191"
                                       placeholder="{{ __('placeholders.speciality_student') }}"
                                       @error('speciality') aria-invalid="true" @enderror>
                                @error('speciality')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('speciality')) }}</div>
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
                                    <input class="form-control @error('current_password') is-invalid @enderror" id="current_password"
                                           name="current_password" type="password" autocomplete="current-password"
                                           placeholder="{{ __('placeholders.current_password') }}" aria-required="true"
                                           @error('current_password') aria-invalid="true" @enderror required>
                                    @include('student.auth.partials.password-toggle', ['target' => 'current_password'])
                                </div>
                                @error('current_password')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('current_password')) }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="password">{{ __('student.profile.new_password') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                                           type="password" minlength="12" autocomplete="new-password"
                                           placeholder="{{ __('placeholders.pw_min12') }}" aria-required="true"
                                           aria-describedby="password-help"
                                           @error('password') aria-invalid="true" @enderror required>
                                    @include('student.auth.partials.password-toggle', ['target' => 'password'])
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ implode(' ', $errors->get('password')) }}</div>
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

    @include('shared.image-preview-script')

    @include('student.partials.password-rules-script')

    @include('student.auth.partials.password-toggle-script')

@endsection
