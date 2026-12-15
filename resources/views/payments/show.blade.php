@extends('front.layout')

@section('title', __('payments.show.title'))
@section('meta_description', __('payments.show.meta_description'))

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('payments.show.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('payments.show.crumb')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="payment-panel">

                        <span class="payment-eyebrow">{{ __('payments.show.eyebrow') }}</span>
                        <h3>{{ __('payments.show.heading') }}</h3>
                        <p class="payment-intro">{{ __('payments.show.intro') }}</p>

                        {{-- The coupon's own message is printed beside its field,
                             so it is not repeated here. --}}
                        @include('front.inc.errors', ['inline' => ['code']])

                        @if (session('status'))
                            <p class="alert alert-success" role="status">{{ session('status') }}</p>
                        @endif

                        <dl class="payment-details">
                            <div>
                                <dt>{{ __('payments.show.course') }}</dt>
                                <dd>{{ $payment->courseName() }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('payments.show.student') }}</dt>
                                <dd>{{ $payment->studentName() }}</dd>
                            </div>
                            @if ($payment->couponDiscount() > 0)
                                {{-- The fee as it was, and what the code took off it,
                                     so the amount due is never a number that came
                                     from nowhere. --}}
                                <div>
                                    <dt>{{ __('payments.coupon.full_fee') }}</dt>
                                    <dd>{{ \App\Support\Money::minor($payment->fullAmount()) }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('payments.coupon.discount', ['code' => $payment->couponCode()]) }}</dt>
                                    <dd class="payment-discount">&minus; {{ \App\Support\Money::minor($payment->couponDiscount()) }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt>{{ __('payments.show.amount') }}</dt>
                                <dd class="payment-amount">{{ $payment->formattedAmount() }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('payments.show.state') }}</dt>
                                <dd>
                                    <span class="academy-status academy-status--{{ $payment->state() }}">{{ $payment->stateLabel() }}</span>
                                </dd>
                            </div>
                        </dl>

                        @if ($testMode && $configured)
                            {{-- Said plainly, before any button: on a test account no
                                 money moves, and the button below is the bank's
                                 confirmation written by hand. Only when the keys
                                 are there: without them there is nothing to test,
                                 and the page says so further down instead. --}}
                            <div class="payment-test" role="note">
                                <strong>{{ __('payments.show.test_title') }}</strong>
                                <p class="mb-0">{{ __('payments.show.test_body') }}</p>
                            </div>
                        @endif

                        @if ($payment->isPaid())
                            <div class="payment-result payment-result--good">
                                <h4>{{ __('payments.show.paid_title') }}</h4>
                                <p class="mb-0">{{ __('payments.show.paid_body', [
                                    'amount' => $payment->formattedAmount(),
                                    'date' => $payment->paidAtLabel(),
                                ]) }}</p>
                            </div>
                        @elseif ($payment->isRefunded())
                            <div class="payment-result">
                                <h4>{{ __('payments.show.refunded_title') }}</h4>
                                <p class="mb-0">{{ __('payments.show.refunded_body', ['amount' => $payment->formattedAmount()]) }}</p>
                            </div>
                        @else
                            {{-- A released place is one state, said once. The place
                                 went back to the course, so there is nothing here to
                                 pay for: no button, no hint about paying, and no
                                 second sentence contradicting the first. --}}
                            @if ($payment->hasExpired())
                                <div class="payment-result payment-result--warn">
                                    <h4>{{ __('payments.show.expired_title') }}</h4>
                                    <p class="mb-0">{{ __('payments.show.expired_body', [
                                        'hours' => \App\Support\PaymentRules::seatHoldHours(),
                                    ]) }}</p>
                                </div>
                            @elseif (! $payUrl)
                                <p class="payment-note">{{ __('payments.show.no_link') }}</p>
                            @elseif (! $configured)
                                <p class="payment-note">{{ __('payments.show.not_configured') }}</p>
                            @else
                                {{-- The code comes first: it changes what the
                                     amount is, so it is chosen before the amount
                                     is paid, not after. --}}
                                @if ($couponUrl)
                                    @if ($payment->couponCode())
                                        <div class="payment-coupon payment-coupon--on">
                                            <p class="payment-coupon-line">
                                                <strong>{{ $payment->couponCode() }}</strong>
                                                <span>{{ __('payments.coupon.on_payment', ['amount' => \App\Support\Money::minor($payment->couponDiscount())]) }}</span>
                                            </p>
                                            @if ($couponRemoveUrl)
                                                <form method="POST" action="{{ $couponRemoveUrl }}" class="payment-actions">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('payments.coupon.remove') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <form method="POST" action="{{ $couponUrl }}" class="payment-coupon">
                                            @csrf
                                            <label class="payment-coupon-label" for="coupon-code">{{ __('payments.coupon.label') }}</label>
                                            <div class="payment-coupon-row">
                                                <input class="form-control @error('code') is-invalid @enderror" id="coupon-code" name="code"
                                                       type="text" value="" maxlength="{{ \App\Models\Coupon::CODE_MAX }}"
                                                       autocomplete="off" autocapitalize="characters" spellcheck="false"
                                                       placeholder="{{ __('payments.coupon.placeholder') }}"
                                                       aria-describedby="coupon-hint coupon-error">
                                                <button type="submit" class="btn btn-outline-secondary">{{ __('payments.coupon.apply') }}</button>
                                            </div>
                                            <p class="form-hint" id="coupon-hint">{{ __('payments.coupon.hint') }}</p>
                                            <div class="invalid-feedback d-block" id="coupon-error">@error('code'){{ implode(' ', $errors->get('code')) }}@enderror</div>
                                        </form>
                                    @endif
                                @endif

                                @if ($testMode && $simulateUrl)
                                    {{-- One button, and in test mode it is the
                                         simulation. A second, quieter button that
                                         did the same thing as the loud one only
                                         made the page ask which one to press. --}}
                                    <form method="POST" action="{{ $simulateUrl }}" class="payment-actions">
                                        @csrf
                                        <button type="submit" class="btn_1">{{ __('payments.show.pay', ['amount' => $payment->formattedAmount()]) }}</button>
                                    </form>
                                    <p class="payment-note payment-note--simulation">{{ __('payments.show.simulated_note') }}</p>

                                    {{-- The real redirect is still reachable, because
                                         that is what gets checked before going live.
                                         A line of text, not a button: it is not what
                                         a student is meant to press. --}}
                                    @if ($payUrl)
                                        <form method="POST" action="{{ $payUrl }}" class="payment-real">
                                            @csrf
                                            <button type="submit" class="payment-real-link">{{ __('payments.show.real_pay') }}</button>
                                        </form>
                                    @endif
                                @else
                                    <form method="POST" action="{{ $payUrl }}" class="payment-actions">
                                        @csrf
                                        <button type="submit" class="btn_1">{{ __('payments.show.pay', ['amount' => $payment->formattedAmount()]) }}</button>
                                    </form>
                                    <p class="payment-note">{{ __('payments.show.pay_hint') }}</p>
                                @endif
                            @endif
                        @endif

                        <p class="payment-back">
                            <a href="{{ route('front.homepage') }}">{{ __('payments.show.back') }}</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
