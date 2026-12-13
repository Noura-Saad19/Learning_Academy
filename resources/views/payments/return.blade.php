@extends('front.layout')

@section('title', __('payments.return.title'))
@section('meta_description', __('payments.return.meta_description'))

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('payments.return.heading'),
        'crumbs' => [
            ['label' => __('student.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('payments.return.heading')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="payment-panel">

                        <h3>{{ __('payments.return.heading') }}</h3>

                        <dl class="payment-details">
                            <div>
                                <dt>{{ __('payments.show.course') }}</dt>
                                <dd>{{ $payment->courseName() }}</dd>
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
                            <div class="payment-test" role="note">
                                <strong>{{ __('payments.show.test_title') }}</strong>
                                <p class="mb-0">{{ __('payments.show.test_body') }}</p>
                            </div>
                        @endif

                        @if ($payment->isPaid())
                            <div class="payment-result payment-result--good">
                                <h4>{{ __('payments.return.paid_title') }}</h4>
                                <p class="mb-0">{{ __('payments.return.paid_body', [
                                    'amount' => $payment->formattedAmount(),
                                    'course' => $payment->courseName(),
                                ]) }}</p>
                            </div>
                        @elseif ($payment->isRefunded())
                            <div class="payment-result">
                                <h4>{{ __('payments.return.refunded_title') }}</h4>
                                <p class="mb-0">{{ __('payments.return.refunded_body') }}</p>
                            </div>
                        @elseif ($payment->status === \App\Models\Payment::FAILED)
                            <div class="payment-result payment-result--warn">
                                <h4>{{ __('payments.return.failed_title') }}</h4>
                                <p class="mb-0">{{ __('payments.return.failed_body') }}</p>
                            </div>
                        @else
                            {{-- The bank has not confirmed yet. This page never marks
                                 anything paid: it only says what the record says. --}}
                            <div class="payment-result">
                                <h4>{{ __('payments.return.waiting_title') }}</h4>
                                <p class="mb-0">{{ __('payments.return.waiting_body') }}</p>
                            </div>
                            <p class="payment-actions">
                                <a class="btn_1" href="{{ route('payments.return', ['payment' => $payment->id]) }}">{{ __('payments.return.refresh') }}</a>
                            </p>
                        @endif

                        <p class="payment-back">
                            <a href="{{ route('front.homepage') }}">{{ __('payments.return.back') }}</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
