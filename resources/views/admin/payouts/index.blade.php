@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.payouts.title') }}</h1>
            <p class="page-sub">{{ __('admin.payouts.subtitle') }}</p>
        </div>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.payouts.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.payouts.search_placeholder') }}"
                   aria-label="{{ __('admin.payouts.search_placeholder') }}">
            <span class="filter-actions">
                @include('admin.inc.search-button')
            </span>
        </form>
    </div>

    <section class="panel">
        @if ($trainers->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.payouts.empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.payouts.th_trainer') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_earned') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_coupons') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_refunded') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_paid_out') }}</th>
                        <th scope="col">{{ __('admin.payouts.th_balance') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($trainers as $trainer)
                        @php($balance = $balances[$trainer->id])
                        <tr>
                            <td data-label="{{ __('admin.payouts.th_trainer') }}">{{ $trainer->name }}</td>
                            <td data-label="{{ __('admin.payouts.th_earned') }}">{{ \App\Support\Money::minor($balance['earned']) }}</td>
                            <td data-label="{{ __('admin.payouts.th_coupons') }}">{{ \App\Support\Money::minor($balance['coupons']) }}</td>
                            <td data-label="{{ __('admin.payouts.th_refunded') }}">{{ \App\Support\Money::minor($balance['refunded']) }}</td>
                            <td data-label="{{ __('admin.payouts.th_paid_out') }}">{{ \App\Support\Money::minor($balance['payouts']) }}</td>
                            <td data-label="{{ __('admin.payouts.th_balance') }}">
                                <strong>{{ \App\Support\Money::minor($balance['balance']) }}</strong>
                            </td>
                            <td data-label="{{ __('common.actions') }}">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.payouts.show', $trainer->id) }}">
                                    {{ __('admin.payouts.open') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $trainers])
        @endif
    </section>
@endsection
