@extends('admin.layout')

@php
    view()->share('inlineErrors', [
        'name', 'city', 'address', 'phone', 'work_hours', 'email', 'map',
        'fb', 'twitter', 'insta', 'logo', 'favicon',
        'currency', 'seat_hold_hours', 'link_hours', 'expiry_cap',
        'lesson_video_max_mb', 'lesson_file_max_mb', 'lesson_file_extensions',
    ]);

    // The logo and the favicon are stored as a file name under public/uploads/settings.
    // The theme's shipped wordmark is not the academy's logo, so the page does
    // not offer it as the current one either.
    $logoUrl = $settings->hasOwnLogo() ? asset('/uploads/settings/'.$settings->logo) : null;
    $faviconUrl = $settings->favicon ? asset('/uploads/settings/'.$settings->favicon) : null;
    // The pictures the cards show when a course or a trainer has none. An
    // uploaded default is shown here; with none the page says the shipped one
    // is in use, so nobody wonders whether the field is broken.
    $defaultCourseUrl = \App\Support\DefaultImages::hasOwnDefault('default_course_image')
        ? asset('/uploads/settings/'.$settings->default_course_image)
        : null;
    $defaultTrainerUrl = \App\Support\DefaultImages::hasOwnDefault('default_trainer_image')
        ? asset('/uploads/settings/'.$settings->default_trainer_image)
        : null;
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.academy.title') }}</h1>
            <p class="page-sub">{{ __('admin.academy.subtitle') }}</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.home') }}">{{ __('admin.academy.back') }}</a>
    </div>

    {{-- One card per block, each with its own save button: a save carries the
         block it came from and writes only that block's fields, so a mistake in
         one card cannot stop another from being saved. --}}
    <div class="settings-cards">
    <form class="card settings-card" id="section-identity" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="identity">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.identity') }}</h2>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">{{ __('admin.academy.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text"
                           value="{{ old('name', $settings->name) }}" maxlength="100" aria-required="true"
                           aria-describedby="name-hint name-error" required>
                    <p class="form-hint" id="name-hint">{{ __('admin.academy.name_hint') }}</p>
                    <div class="invalid-feedback" id="name-error">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="email">{{ __('admin.academy.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                           value="{{ old('email', $settings->email) }}" maxlength="191" aria-required="true"
                           aria-describedby="email-hint email-error" required>
                    <p class="form-hint" id="email-hint">{{ __('admin.academy.email_hint') }}</p>
                    <div class="invalid-feedback" id="email-error">@error('email'){{ implode(' ', $errors->get('email')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="phone">{{ __('admin.academy.phone') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel"
                           inputmode="tel" value="{{ old('phone', $settings->phone) }}" maxlength="30" aria-required="true"
                           aria-describedby="phone-hint phone-error" required>
                    <p class="form-hint" id="phone-hint">{{ __('admin.academy.phone_hint') }}</p>
                    <div class="invalid-feedback" id="phone-error">@error('phone'){{ implode(' ', $errors->get('phone')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="work_hours">{{ __('admin.academy.work_hours') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('work_hours') is-invalid @enderror" id="work_hours" name="work_hours" type="text"
                           value="{{ old('work_hours', $settings->work_hours) }}" maxlength="100" aria-required="true"
                           aria-describedby="work_hours-error" required>
                    <div class="invalid-feedback" id="work_hours-error">@error('work_hours'){{ implode(' ', $errors->get('work_hours')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="work_hours_ar">{{ __('admin.academy.work_hours_ar') }}</label>
                    <input class="form-control @error('work_hours_ar') is-invalid @enderror" id="work_hours_ar" name="work_hours_ar" type="text"
                           value="{{ old('work_hours_ar', $settings->work_hours_ar) }}" maxlength="100" dir="rtl"
                           aria-describedby="work_hours_ar-hint work_hours_ar-error">
                    <p class="form-hint" id="work_hours_ar-hint">{{ __('admin.academy.work_hours_ar_hint') }}</p>
                    <div class="invalid-feedback" id="work_hours_ar-error">@error('work_hours_ar'){{ implode(' ', $errors->get('work_hours_ar')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="city">{{ __('admin.academy.city') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('city') is-invalid @enderror" id="city" name="city" type="text"
                           value="{{ old('city', $settings->city) }}" maxlength="100" aria-required="true"
                           aria-describedby="city-error" required>
                    <div class="invalid-feedback" id="city-error">@error('city'){{ implode(' ', $errors->get('city')) }}@enderror</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="address">{{ __('admin.academy.address') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('address') is-invalid @enderror" id="address" name="address" type="text"
                           value="{{ old('address', $settings->address) }}" maxlength="255" aria-required="true"
                           aria-describedby="address-error" required>
                    <div class="invalid-feedback" id="address-error">@error('address'){{ implode(' ', $errors->get('address')) }}@enderror</div>
                </div>

                <div class="col-12">
                    <label class="form-label" for="map">{{ __('admin.academy.map') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <textarea class="form-control @error('map') is-invalid @enderror" id="map" name="map" rows="3"
                              maxlength="2000" dir="ltr" aria-describedby="map-hint map-error">{{ old('map', $settings->map) }}</textarea>
                    <p class="form-hint" id="map-hint">{{ __('admin.academy.map_hint') }}</p>
                    <div class="invalid-feedback" id="map-error">@error('map'){{ implode(' ', $errors->get('map')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-social" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="social">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.social') }}</h2>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="fb">{{ __('admin.academy.fb') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('fb') is-invalid @enderror" id="fb" name="fb" type="url"
                           value="{{ old('fb', $settings->fb) }}" maxlength="255" dir="ltr" aria-describedby="fb-hint fb-error">
                    <p class="form-hint" id="fb-hint">{{ __('admin.academy.social_hint') }}</p>
                    <div class="invalid-feedback" id="fb-error">@error('fb'){{ implode(' ', $errors->get('fb')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="twitter">{{ __('admin.academy.twitter') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('twitter') is-invalid @enderror" id="twitter" name="twitter" type="url"
                           value="{{ old('twitter', $settings->twitter) }}" maxlength="255" dir="ltr" aria-describedby="twitter-error">
                    <div class="invalid-feedback" id="twitter-error">@error('twitter'){{ implode(' ', $errors->get('twitter')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="insta">{{ __('admin.academy.insta') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('insta') is-invalid @enderror" id="insta" name="insta" type="url"
                           value="{{ old('insta', $settings->insta) }}" maxlength="255" dir="ltr" aria-describedby="insta-error">
                    <div class="invalid-feedback" id="insta-error">@error('insta'){{ implode(' ', $errors->get('insta')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-payments" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="payments">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.payments') }}</h2>
            <p class="form-hint">{{ __('admin.academy.payments_hint') }}</p>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="currency">{{ __('admin.academy.currency') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('currency') is-invalid @enderror" id="currency" name="currency" type="text"
                           value="{{ old('currency', $paymentRules['currency']) }}" maxlength="3" minlength="3" dir="ltr"
                           aria-required="true" aria-describedby="currency-hint currency-error" required>
                    <p class="form-hint" id="currency-hint">{{ __('admin.academy.currency_hint') }}</p>
                    <div class="invalid-feedback" id="currency-error">@error('currency'){{ implode(' ', $errors->get('currency')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="seat_hold_hours">{{ __('admin.academy.seat_hold_hours') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('seat_hold_hours') is-invalid @enderror" id="seat_hold_hours" name="seat_hold_hours" type="number"
                           value="{{ old('seat_hold_hours', $paymentRules['seat_hold_hours']) }}" min="0" max="8760" step="1" dir="ltr"
                           aria-required="true" aria-describedby="seat_hold_hours-hint seat_hold_hours-error" required>
                    <p class="form-hint" id="seat_hold_hours-hint">{{ __('admin.academy.seat_hold_hours_hint') }}</p>
                    <div class="invalid-feedback" id="seat_hold_hours-error">@error('seat_hold_hours'){{ implode(' ', $errors->get('seat_hold_hours')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="link_hours">{{ __('admin.academy.link_hours') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('link_hours') is-invalid @enderror" id="link_hours" name="link_hours" type="number"
                           value="{{ old('link_hours', $paymentRules['link_hours']) }}" min="1" max="8760" step="1" dir="ltr"
                           aria-required="true" aria-describedby="link_hours-hint link_hours-error" required>
                    <p class="form-hint" id="link_hours-hint">{{ __('admin.academy.link_hours_hint') }}</p>
                    <div class="invalid-feedback" id="link_hours-error">@error('link_hours'){{ implode(' ', $errors->get('link_hours')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="expiry_cap">{{ __('admin.academy.expiry_cap') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('expiry_cap') is-invalid @enderror" id="expiry_cap" name="expiry_cap" type="number"
                           value="{{ old('expiry_cap', $paymentRules['expiry_cap']) }}" min="0" max="100" step="1" dir="ltr"
                           aria-required="true" aria-describedby="expiry_cap-hint expiry_cap-error" required>
                    <p class="form-hint" id="expiry_cap-hint">{{ __('admin.academy.expiry_cap_hint') }}</p>
                    <div class="invalid-feedback" id="expiry_cap-error">@error('expiry_cap'){{ implode(' ', $errors->get('expiry_cap')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-tax" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="tax">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.tax') }}</h2>
            <p class="form-hint">{{ __('admin.academy.tax_hint') }}</p>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="tax_number">{{ __('admin.academy.tax_number') }}</label>
                    <input class="form-control @error('tax_number') is-invalid @enderror" id="tax_number" name="tax_number" type="text"
                           value="{{ old('tax_number', $settings->tax_number) }}" maxlength="60" dir="ltr"
                           aria-describedby="tax_number-hint tax_number-error">
                    <p class="form-hint" id="tax_number-hint">{{ __('admin.academy.tax_number_hint') }}</p>
                    <div class="invalid-feedback" id="tax_number-error">@error('tax_number'){{ implode(' ', $errors->get('tax_number')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="tax_rate">{{ __('admin.academy.tax_rate') }}</label>
                    <input class="form-control @error('tax_rate') is-invalid @enderror" id="tax_rate" name="tax_rate" type="number"
                           value="{{ old('tax_rate', $settings->tax_rate) }}" min="0" max="100" step="0.01" dir="ltr"
                           aria-describedby="tax_rate-hint tax_rate-error">
                    <p class="form-hint" id="tax_rate-hint">{{ __('admin.academy.tax_rate_hint') }}</p>
                    <div class="invalid-feedback" id="tax_rate-error">@error('tax_rate'){{ implode(' ', $errors->get('tax_rate')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    {{-- The commission is a row per category, each with its own route and its
         own save, so it keeps its own card and its own forms. --}}
    <section class="card settings-card" id="section-commission">
        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.commission.title') }}</h2>
            <p class="form-hint">{{ __('admin.commission.intro') }}</p>
        </div>

        <div class="settings-card-body">
            <p class="form-hint mb-3">{{ __('admin.commission.intro') }}</p>

            @if ($categories->isEmpty())
                <div class="panel">
                    <div class="empty-state">
                        <strong>{{ __('admin.commission.no_categories') }}</strong>
                    </div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                        <tr>
                            <th scope="col">{{ __('admin.commission.category') }}</th>
                            <th scope="col">{{ __('admin.commission.rate') }}</th>
                            <th scope="col">{{ __('admin.commission.min_price') }}</th>
                            <th scope="col">{{ __('admin.commission.max_price') }}</th>
                            <th scope="col" class="text-end">{{ __('admin.commission.save') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>{{ $category->name }}</td>
                                <td colspan="3">
                                    <form method="POST" class="d-flex flex-wrap gap-2 align-items-start"
                                          action="{{ route('admin.settings.commission.update', $category->id) }}">
                                        @csrf
                                        <div>
                                            <label class="form-label" for="rate-{{ $category->id }}">{{ __('admin.commission.rate') }}</label>
                                            <input class="form-control form-control-sm" id="rate-{{ $category->id }}"
                                                   name="commission_rate" type="number" min="0" max="100" step="0.01"
                                                   dir="ltr" required value="{{ old('commission_rate', $category->commission_rate) }}">
                                        </div>
                                        <div>
                                            <label class="form-label" for="min-{{ $category->id }}">{{ __('admin.commission.min_price') }}</label>
                                            <input class="form-control form-control-sm" id="min-{{ $category->id }}"
                                                   name="min_price" type="number" min="0" step="1" dir="ltr"
                                                   value="{{ old('min_price', $category->min_price) }}">
                                        </div>
                                        <div>
                                            <label class="form-label" for="max-{{ $category->id }}">{{ __('admin.commission.max_price') }}</label>
                                            <input class="form-control form-control-sm" id="max-{{ $category->id }}"
                                                   name="max_price" type="number" min="0" step="1" dir="ltr"
                                                   value="{{ old('max_price', $category->max_price) }}">
                                        </div>
                                        <div class="align-self-end">
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('admin.commission.save') }}</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    {{-- What a price in this category buys today, so the
                                         numbers above can be read against a real course. --}}
                                    <span class="cell-muted">
                                        @if ($category->priceRangeSentence())
                                            {{ $category->priceRangeSentence() }}
                                        @else
                                            {{ __('admin.commission.no_range') }}
                                        @endif
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
    <form class="card settings-card" id="section-lessons" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="lessons">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.lessons') }}</h2>
            <p class="form-hint">{{ __('admin.academy.lessons_hint') }}</p>
        </div>

        <div class="settings-card-body">
            @if ($lessonLimits['above_server_ceiling'])
                <div class="alert alert-warning" role="alert">
                    {{ __('admin.academy.lesson_server_limit_warning', ['ceiling' => $lessonLimits['server_ceiling']]) }}
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="lesson_video_max_mb">{{ __('admin.academy.lesson_video_max') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('lesson_video_max_mb') is-invalid @enderror" id="lesson_video_max_mb" name="lesson_video_max_mb" type="number"
                           value="{{ old('lesson_video_max_mb', $lessonLimits['video_mb']) }}" min="1" max="{{ $lessonLimits['max_mb'] }}" step="1" dir="ltr"
                           aria-required="true" aria-describedby="lesson_video_max_mb-hint lesson_video_max_mb-error" required>
                    <p class="form-hint" id="lesson_video_max_mb-hint">{{ __('admin.academy.lesson_video_max_hint', ['max' => $lessonLimits['max_mb']]) }}</p>
                    <div class="invalid-feedback" id="lesson_video_max_mb-error">@error('lesson_video_max_mb'){{ implode(' ', $errors->get('lesson_video_max_mb')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="lesson_file_max_mb">{{ __('admin.academy.lesson_file_max') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('lesson_file_max_mb') is-invalid @enderror" id="lesson_file_max_mb" name="lesson_file_max_mb" type="number"
                           value="{{ old('lesson_file_max_mb', $lessonLimits['file_mb']) }}" min="1" max="{{ $lessonLimits['max_mb'] }}" step="1" dir="ltr"
                           aria-required="true" aria-describedby="lesson_file_max_mb-hint lesson_file_max_mb-error" required>
                    <p class="form-hint" id="lesson_file_max_mb-hint">{{ __('admin.academy.lesson_file_max_hint', ['max' => $lessonLimits['max_mb']]) }}</p>
                    <div class="invalid-feedback" id="lesson_file_max_mb-error">@error('lesson_file_max_mb'){{ implode(' ', $errors->get('lesson_file_max_mb')) }}@enderror</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="lesson_file_extensions">{{ __('admin.academy.lesson_extensions') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('lesson_file_extensions') is-invalid @enderror" id="lesson_file_extensions" name="lesson_file_extensions" type="text"
                           value="{{ old('lesson_file_extensions', $lessonLimits['extensions']) }}" maxlength="255" dir="ltr"
                           aria-required="true" aria-describedby="lesson_file_extensions-hint lesson_file_extensions-error" required>
                    <p class="form-hint" id="lesson_file_extensions-hint">{{ __('admin.academy.lesson_extensions_hint', ['known' => $lessonLimits['known']]) }}</p>
                    <div class="invalid-feedback" id="lesson_file_extensions-error">@error('lesson_file_extensions'){{ implode(' ', $errors->get('lesson_file_extensions')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-winback" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="winback">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.winback') }}</h2>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="winback_days">{{ __('admin.academy.winback_days') }}</label>
                    <input class="form-control @error('winback_days') is-invalid @enderror" id="winback_days" name="winback_days"
                           type="number" min="0" max="365" value="{{ old('winback_days', $settings->winback_days) }}"
                           aria-describedby="winback-hint">
                    <p class="form-hint" id="winback-hint">{{ __('admin.academy.winback_days_hint') }}</p>
                    <div class="invalid-feedback">@error('winback_days'){{ implode(' ', $errors->get('winback_days')) }}@enderror</div>
                </div>
            </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-legal" method="POST"
          action="{{ route('admin.settings.academy.update') }}">
        @csrf
        <input type="hidden" name="section" value="legal">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.legal.title') }}</h2>
            <p class="form-hint">{{ __('admin.legal.intro') }}</p>
        </div>

        <div class="settings-card-body">
            <div class="row g-3">
                @foreach ([['privacy_policy', 'privacy_title'], ['privacy_policy_ar', 'privacy_title_ar'], ['terms', 'terms_title'], ['terms_ar', 'terms_title_ar']] as [$field, $label])
                    <div class="col-lg-6">
                        <label class="form-label" for="{{ $field }}">{{ __('admin.legal.'.$label) }}</label>
                        <textarea class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}"
                                  rows="8" maxlength="20000"
                                  dir="{{ str_ends_with($field, '_ar') ? 'rtl' : 'ltr' }}">{{ old($field, $settings->{$field}) }}</textarea>
                        <p class="form-hint">{{ __('admin.legal.'.$label.'_hint') }}</p>
                        <div class="invalid-feedback">@error($field){{ implode(' ', $errors->get($field)) }}@enderror</div>
                    </div>
                @endforeach
            </div>

            <p class="form-hint">
                <a href="{{ route('front.legal.privacy') }}" target="_blank" rel="noopener">{{ __('admin.legal.see_privacy') }}</a>
                &middot;
                <a href="{{ route('front.legal.terms') }}" target="_blank" rel="noopener">{{ __('admin.legal.see_terms') }}</a>
            </p>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    <form class="card settings-card" id="section-marks" method="POST"
          action="{{ route('admin.settings.academy.update') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="section" value="marks">

        <div class="settings-card-head">
            <h2 class="form-block-title">{{ __('admin.academy.marks') }}</h2>
        </div>

        <div class="settings-card-body">

                <div class="mb-3">
                    <label class="form-label" for="logo">{{ __('admin.academy.logo') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" type="file"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="logo-hint logo-error">
                    <p class="form-text" id="logo-hint">
                        @if ($logoUrl)
                            {{ __('admin.academy.current_file', ['file' => $settings->logo]) }}
                        @else
                            {{ __('admin.academy.no_file') }}
                        @endif
                        {{ __('admin.academy.logo_hint') }}
                    </p>
                    <div class="invalid-feedback" id="logo-error">@error('logo'){{ implode(' ', $errors->get('logo')) }}@enderror</div>

                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $settings->name }}" style="display: block; max-width: 100%; max-height: 74px; margin-top: 10px;">
                    @endif
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_logo" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo" value="1"
                               @if(old('remove_logo')) checked @endif>
                        <label class="form-check-label" for="remove_logo">{{ __('admin.academy.remove_logo') }}</label>
                        <p class="form-text mb-0">{{ __('admin.academy.remove_logo_hint') }}</p>
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label" for="favicon">{{ __('admin.academy.favicon') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('favicon') is-invalid @enderror" id="favicon" name="favicon" type="file"
                           accept=".png,.jpg,.jpeg,.ico,image/png,image/jpeg,image/vnd.microsoft.icon" aria-describedby="favicon-hint favicon-error">
                    <p class="form-text" id="favicon-hint">
                        @if ($faviconUrl)
                            {{ __('admin.academy.current_file', ['file' => $settings->favicon]) }}
                        @else
                            {{ __('admin.academy.no_file') }}
                        @endif
                        {{ __('admin.academy.favicon_hint') }}
                    </p>
                    <div class="invalid-feedback" id="favicon-error">@error('favicon'){{ implode(' ', $errors->get('favicon')) }}@enderror</div>

                    @if ($faviconUrl)
                        <img src="{{ $faviconUrl }}" alt="{{ __('admin.academy.favicon') }}" style="display: block; max-width: 40px; max-height: 40px; margin-top: 10px;">
                    @endif
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_favicon" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_favicon" id="remove_favicon" value="1"
                               @if(old('remove_favicon')) checked @endif>
                        <label class="form-check-label" for="remove_favicon">{{ __('admin.academy.remove_favicon') }}</label>
                        <p class="form-text mb-0">{{ __('admin.academy.remove_favicon_hint') }}</p>
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label" for="default_course_image">{{ __('admin.academy.default_course_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('default_course_image') is-invalid @enderror" id="default_course_image" name="default_course_image" type="file"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="default_course_image-hint default_course_image-error">
                    <p class="form-text" id="default_course_image-hint">
                        @if ($defaultCourseUrl)
                            {{ __('admin.academy.current_file', ['file' => $settings->default_course_image]) }}
                        @else
                            {{ __('admin.academy.default_image_shipped') }}
                        @endif
                        {{ __('admin.academy.default_course_image_hint') }}
                    </p>
                    <div class="invalid-feedback" id="default_course_image-error">@error('default_course_image'){{ implode(' ', $errors->get('default_course_image')) }}@enderror</div>

                    <img src="{{ $defaultCourseUrl ?: asset(\App\Support\DefaultImages::COURSE_PLACEHOLDER) }}"
                         alt="{{ __('admin.academy.default_course_image') }}"
                         style="display: block; max-width: 220px; height: auto; margin-top: 10px; border-radius: 8px;">
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_default_course_image" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_default_course_image" id="remove_default_course_image" value="1"
                               @if(old('remove_default_course_image')) checked @endif>
                        <label class="form-check-label" for="remove_default_course_image">{{ __('admin.academy.remove_default_course_image') }}</label>
                        <p class="form-text mb-0">{{ __('admin.academy.remove_default_course_image_hint') }}</p>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="default_trainer_image">{{ __('admin.academy.default_trainer_image') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                    <input class="form-control @error('default_trainer_image') is-invalid @enderror" id="default_trainer_image" name="default_trainer_image" type="file"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="default_trainer_image-hint default_trainer_image-error">
                    <p class="form-text" id="default_trainer_image-hint">
                        @if ($defaultTrainerUrl)
                            {{ __('admin.academy.current_file', ['file' => $settings->default_trainer_image]) }}
                        @else
                            {{ __('admin.academy.default_image_shipped') }}
                        @endif
                        {{ __('admin.academy.default_trainer_image_hint') }}
                    </p>
                    <div class="invalid-feedback" id="default_trainer_image-error">@error('default_trainer_image'){{ implode(' ', $errors->get('default_trainer_image')) }}@enderror</div>

                    <img src="{{ $defaultTrainerUrl ?: asset(\App\Support\DefaultImages::TRAINER_PLACEHOLDER) }}"
                         alt="{{ __('admin.academy.default_trainer_image') }}"
                         style="display: block; width: 50px; height: 50px; margin-top: 10px;">
                    <div class="form-check mb-2">
                        <input type="hidden" name="remove_default_trainer_image" value="0">
                        <input class="form-check-input" type="checkbox" name="remove_default_trainer_image" id="remove_default_trainer_image" value="1"
                               @if(old('remove_default_trainer_image')) checked @endif>
                        <label class="form-check-label" for="remove_default_trainer_image">{{ __('admin.academy.remove_default_trainer_image') }}</label>
                        <p class="form-text mb-0">{{ __('admin.academy.remove_default_trainer_image_hint') }}</p>
                    </div>
                </div>
        </div>

        <div class="settings-card-actions">
            <button class="btn btn-primary" type="submit">{{ __('admin.academy.save_block') }}</button>
        </div>
    </form>
    </div>
@endsection
