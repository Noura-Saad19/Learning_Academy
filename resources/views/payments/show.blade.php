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

                        @include('front.inc.errors')

                        <dl class="payment-details">
                            <div>
                                <dt>{{ __('payments.show.course') }}</dt>
                                <dd>{{ $payment->courseName() }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('payments.show.student') }}</dt>
                                <dd>{{ $payment->studentName() }}</dd>
                            </div>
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

                        @if ($testMode)
                            {{-- Said plainly, before any button: on a test account no
                                 money moves, and the button below is the bank's
                                 confirmation written by hand. --}}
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
                            @if ($payment->hasExpired())
                                <div class="payment-result payment-result--warn">
                                    <h4>{{ __('payments.show.expired_title') }}</h4>
                                    <p class="mb-0">{{ __('payments.show.expired_body', [
                                        'hours' => (int) config('services.payments.seat_hold_hours'),
                                    ]) }}</p>
                                </div>
                            @endif

                            @if (! $payUrl)
                                <p class="payment-note">{{ __('payments.show.no_link') }}</p>
                            @elseif (! $configured)
                                <p class="payment-note">{{ __('payments.show.not_configured') }}</p>
                            @else
                                <form method="POST" action="{{ $payUrl }}" class="payment-actions">
                                    @csrf
                                    <button type="submit" class="btn_1">{{ __('payments.show.pay', ['amount' => $payment->formattedAmount()]) }}</button>
                                </form>
                                <p class="payment-note">{{ __('payments.show.pay_hint') }}</p>
                            @endif
                        @endif

                        @if ($testMode && $simulateUrl && ! $payment->isSettled())
                            <form method="POST" action="{{ $simulateUrl }}" class="payment-actions payment-actions--test">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary">{{ __('payments.show.test_pay') }}</button>
                            </form>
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
