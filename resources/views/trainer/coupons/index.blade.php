@extends('trainer.layout')
@section('title', __('trainer.coupons.title'))
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}">{{ __('trainer.coupons.back_dashboard') }}</a>

    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.coupons.eyebrow') }}</p>
            <h1>{{ __('trainer.coupons.title') }}</h1>
            <p>{{ __('trainer.coupons.intro') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('trainer.coupons.create') }}">{{ __('trainer.coupons.new') }}</a>
    </section>

    @if ($coupons->isEmpty())
        <div class="card">
            <div class="empty">
                <h3>{{ __('trainer.coupons.empty_title') }}</h3>
                <p>{{ __('trainer.coupons.empty_body') }}</p>
            </div>
        </div>
    @else
        <div class="card roster">
            @foreach ($coupons as $coupon)
                <article class="course-row">
                    <h3><strong dir="ltr">{{ $coupon->code }}</strong></h3>
                    <div class="course-tags">
                        {{-- Where the code stands with the academy, before what it does. --}}
                        <span class="pill {{ ['awaiting' => 'pill-pending', 'refused' => 'pill-light', 'approved' => ''][$coupon->approvalState()] ?? '' }}">{{ __('trainer.coupons.states.'.$coupon->approvalState()) }}</span>
                        <span class="pill">{{ $coupon->valueLabel() }}</span>
                        <span class="pill">{{ $coupon->course->name ?? __('trainer.coupons.all_courses') }}</span>
                        <span class="pill">
                            @if ($coupon->max_uses === null)
                                {{ trans_choice('trainer.coupons.uses_unlimited', $coupon->live_uses_count, ['count' => $coupon->live_uses_count]) }}
                            @else
                                {{ __('trainer.coupons.uses_of', ['used' => $coupon->live_uses_count, 'max' => $coupon->max_uses]) }}
                            @endif
                        </span>
                        <span class="pill">
                            @if ($coupon->expires_at === null)
                                {{ __('trainer.coupons.no_end') }}
                            @else
                                {{ __('trainer.coupons.ends_on', ['date' => $coupon->expires_at->translatedFormat('d M Y')]) }}
                            @endif
                        </span>
                    </div>
                    @if ($coupon->isRefused())
                        {{-- The academy's reason, in the academy's own words: the
                             trainer wrote the code and can write another. --}}
                        <p class="notice notice-error">{{ __('trainer.coupons.refusal_title') }} {{ $coupon->refusal_reason }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="field-hint">{{ __('trainer.coupons.locked_note') }}</p>
    @endif
@endsection
