@extends('admin.layout')

@section('content')
    @php
        $money = function ($minor) {
            return \App\Support\Money::minor($minor);
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.revenue.title') }}</h1>
            <p class="page-sub">
                {{ __('admin.revenue.subtitle', [
                    'from' => $report->from()->translatedFormat('d M Y'),
                    'to' => $report->to()->translatedFormat('d M Y'),
                ]) }}
            </p>
        </div>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.revenue.index') }}">
            <label class="visually-hidden" for="from">{{ __('admin.revenue.from') }}</label>
            <input class="form-control filter-control" id="from" name="from" type="date" value="{{ $report->fromInput() }}"
                   aria-label="{{ __('admin.revenue.from') }}">

            <label class="visually-hidden" for="to">{{ __('admin.revenue.to') }}</label>
            <input class="form-control filter-control" id="to" name="to" type="date" value="{{ $report->toInput() }}"
                   aria-label="{{ __('admin.revenue.to') }}">

            <span class="filter-actions">
                @include('admin.inc.search-button')

                <a class="btn btn-outline-secondary filter-control"
                   href="{{ route('admin.exports.revenue', ['from' => $report->fromInput(), 'to' => $report->toInput()]) }}">
                    {{ __('admin.exports.revenue') }}
                </a>
                <a class="btn btn-outline-secondary filter-control"
                   href="{{ route('admin.exports.payments', ['from' => $report->fromInput(), 'to' => $report->toInput()]) }}">
                    {{ __('admin.exports.payments') }}
                </a>

                @foreach ($presets as $preset)
                    <a class="btn btn-outline-secondary filter-control"
                       href="{{ route('admin.revenue.index', ['from' => $preset['from'], 'to' => $preset['to']]) }}">{{ $preset['label'] }}</a>
                @endforeach
            </span>
        </form>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($totals['collected']) }}</p>
                <p class="stat-label">{{ __('admin.revenue.collected') }}</p>
            </div>
            <span class="stat-link">{{ trans_choice('admin.revenue.payments_count', $totals['paid_count'], ['count' => $totals['paid_count']]) }}</span>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($totals['net']) }}</p>
                <p class="stat-label">{{ __('admin.revenue.net') }}</p>
            </div>
            <span class="stat-link">{{ __('admin.revenue.refunded_line', ['amount' => $money($totals['refunded'])]) }}</span>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($totals['outstanding']) }}</p>
                <p class="stat-label">{{ __('admin.revenue.outstanding') }}</p>
            </div>
            <span class="stat-link">{{ trans_choice('admin.revenue.waiting_count', $totals['outstanding_count'], ['count' => $totals['outstanding_count']]) }}</span>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($totals['lapsed']) }}</p>
                <p class="stat-label">{{ __('admin.revenue.lapsed') }}</p>
            </div>
            <span class="stat-link">{{ trans_choice('admin.revenue.lapsed_count', $totals['lapsed_count'], ['count' => $totals['lapsed_count']]) }}</span>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($totals['discounts']) }}</p>
                <p class="stat-label">{{ __('admin.revenue.discounts') }}</p>
            </div>
            <span class="stat-link">
                <a href="{{ route('admin.coupons.index') }}">{{ __('admin.revenue.see_coupons') }}</a>
            </span>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('admin.revenue.by_course') }}</h2>
            <span class="panel-count">{{ trans_choice('admin.revenue.courses_count', count($courses), ['count' => count($courses)]) }}</span>
        </div>

        @if (empty($courses))
            <div class="empty-state">
                <strong>{{ __('admin.revenue.empty_title') }}</strong>
                {{ __('admin.revenue.empty_body') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.revenue.th_course') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_paid_count') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_collected') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_refunded') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_outstanding') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_lapsed') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($courses as $row)
                        <tr>
                            <td data-label="{{ __('admin.revenue.th_course') }}">{{ $row['label'] }}</td>
                            <td data-label="{{ __('admin.revenue.th_paid_count') }}">{{ $row['paid_count'] }}</td>
                            <td data-label="{{ __('admin.revenue.th_collected') }}">{{ $money($row['collected']) }}</td>
                            <td data-label="{{ __('admin.revenue.th_refunded') }}">{{ $money($row['refunded']) }}</td>
                            <td data-label="{{ __('admin.revenue.th_outstanding') }}">
                                {{ $money($row['outstanding']) }}
                                @if ($row['outstanding_count'] > 0)
                                    <span class="text-muted small d-block">{{ trans_choice('admin.revenue.waiting_count', $row['outstanding_count'], ['count' => $row['outstanding_count']]) }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('admin.revenue.th_lapsed') }}">
                                {{ $money($row['lapsed']) }}
                                @if ($row['lapsed_count'] > 0)
                                    <span class="text-muted small d-block">{{ trans_choice('admin.revenue.lapsed_count', $row['lapsed_count'], ['count' => $row['lapsed_count']]) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel-head">
            <div class="panel-heading">
                <h2>{{ __('admin.revenue.by_trainer') }}</h2>
                {{-- Said here so the table cannot be read as a trainer's own
                     statement: these are the courses' numbers, not what the
                     academy owes anyone. --}}
                <p class="panel-note">{{ __('admin.revenue.by_trainer_note') }}</p>
            </div>
            <span class="panel-count">{{ trans_choice('admin.revenue.trainers_count', count($trainers), ['count' => count($trainers)]) }}</span>
        </div>

        @if (empty($trainers))
            <div class="empty-state">
                <strong>{{ __('admin.revenue.empty_title') }}</strong>
                {{ __('admin.revenue.empty_body') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.revenue.th_trainer') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_paid_count') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_collected') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_refunded') }}</th>
                        <th scope="col">{{ __('admin.revenue.th_outstanding') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($trainers as $row)
                        <tr>
                            <td data-label="{{ __('admin.revenue.th_trainer') }}">{{ $row['label'] }}</td>
                            <td data-label="{{ __('admin.revenue.th_paid_count') }}">{{ $row['paid_count'] }}</td>
                            <td data-label="{{ __('admin.revenue.th_collected') }}">{{ $money($row['collected']) }}</td>
                            <td data-label="{{ __('admin.revenue.th_refunded') }}">{{ $money($row['refunded']) }}</td>
                            <td data-label="{{ __('admin.revenue.th_outstanding') }}">
                                {{ $money($row['outstanding']) }}
                                @if ($row['outstanding_count'] > 0)
                                    <span class="text-muted small d-block">{{ trans_choice('admin.revenue.waiting_count', $row['outstanding_count'], ['count' => $row['outstanding_count']]) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
