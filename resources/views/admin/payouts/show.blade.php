@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $trainer->name }}</h1>
            <p class="page-sub">{{ __('admin.payouts.show_subtitle') }}</p>
        </div>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.payouts.index') }}">{{ __('admin.payouts.back') }}</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-value">{{ \App\Support\Money::minor($summary['balance']) }}</div>
            <div class="stat-label">{{ __('admin.payouts.th_balance') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ \App\Support\Money::minor($summary['earned']) }}</div>
            <div class="stat-label">{{ __('admin.payouts.th_earned') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ \App\Support\Money::minor($summary['coupons']) }}</div>
            <div class="stat-label">{{ __('admin.payouts.th_coupons') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ \App\Support\Money::minor($summary['refunded']) }}</div>
            <div class="stat-label">{{ __('admin.payouts.th_refunded') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ \App\Support\Money::minor($summary['payouts']) }}</div>
            <div class="stat-label">{{ __('admin.payouts.th_paid_out') }}</div>
        </div>
    </div>

    <section class="panel">
        <h6>{{ __('admin.payouts.record_title') }}</h6>
        <p class="page-sub">{{ __('admin.payouts.record_hint') }}</p>

        <form method="POST" action="{{ route('admin.payouts.store', $trainer->id) }}" class="filter-bar">
            @csrf
            <input class="form-control filter-control" name="amount" type="number" step="0.01" min="0.01"
                   value="{{ old('amount') }}" placeholder="{{ __('admin.payouts.f_amount') }}"
                   aria-label="{{ __('admin.payouts.f_amount') }}" required>
            <input class="form-control filter-control" name="paid_at" type="date"
                   value="{{ old('paid_at', now()->toDateString()) }}" aria-label="{{ __('admin.payouts.f_paid_at') }}" required>
            <select class="form-select filter-control" name="method" aria-label="{{ __('admin.payouts.f_method') }}">
                @foreach ($methods as $value => $label)
                    <option value="{{ $value }}" @if (old('method') === $value) selected @endif>{{ __('admin.payouts.method_'.$value) }}</option>
                @endforeach
            </select>
            <input class="form-control filter-control" name="reference" value="{{ old('reference') }}"
                   placeholder="{{ __('admin.payouts.f_reference') }}" aria-label="{{ __('admin.payouts.f_reference') }}">
            <input class="form-control filter-control" name="note" value="{{ old('note') }}"
                   placeholder="{{ __('admin.payouts.f_note') }}" aria-label="{{ __('admin.payouts.f_note') }}">
            <span class="filter-actions">
                <button class="btn btn-primary filter-control" type="submit">{{ __('admin.payouts.record_button') }}</button>
            </span>
        </form>
    </section>

    <section class="panel">
        <h6>{{ __('admin.payouts.history_title') }}</h6>
        @if ($payouts->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.payouts.history_empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.payouts.th_date') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_amount') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_method') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_reference') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_note') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($payouts as $payout)
                        <tr>
                            <td data-label="{{ __('admin.payouts.th_date') }}" style="white-space: nowrap">{{ $payout->paid_at?->format('Y-m-d') }}</td>
                            <td data-label="{{ __('admin.payouts.th_amount') }}">{{ \App\Support\Money::minor($payout->amount) }}</td>
                            <td data-label="{{ __('admin.payouts.th_method') }}">{{ __('admin.payouts.method_'.$payout->method) }}</td>
                            <td data-label="{{ __('admin.payouts.th_reference') }}" dir="ltr">{{ $payout->reference }}</td>
                            <td data-label="{{ __('admin.payouts.th_note') }}">{{ $payout->note }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <h6>{{ __('admin.payouts.payments_title') }}</h6>
        @if ($payments->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.payouts.payments_empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.payouts.th_date') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_course') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_charged') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_share') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_state') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td data-label="{{ __('admin.payouts.th_date') }}" style="white-space: nowrap">{{ $payment->paid_at?->format('Y-m-d') }}</td>
                            <td data-label="{{ __('admin.payouts.th_course') }}">{{ $payment->course->name ?? '' }}</td>
                            <td data-label="{{ __('admin.payouts.th_charged') }}">{{ \App\Support\Money::minor($payment->amount) }}</td>
                            <td data-label="{{ __('admin.payouts.th_share') }}">{{ \App\Support\Money::minor($payment->trainer_share) }}</td>
                            <td data-label="{{ __('admin.payouts.th_state') }}">{{ __('admin.payouts.state_'.$payment->status) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
