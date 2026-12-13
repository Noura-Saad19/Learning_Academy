@extends('admin.layout')

@push('styles')
    <style>
        /* The source line under each headline number: small, quiet, and never
           in the way of the figure it explains. */
        .kpi-source {
            margin: 0;
            font-size: 11.5px;
            line-height: 1.5;
            color: var(--muted);
        }

        /* The places a course holds: the figure, the share of it, and the bar
           underneath, so one column answers "how full" twice over. */
        .kpi-places {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 7px;
            font-size: 12.5px;
            color: #4a4a5a;
            font-variant-numeric: tabular-nums;
        }

        .kpi-fill-value {
            font-weight: 600;
            color: var(--navy);
        }

        .kpi-state {
            display: inline-flex;
            align-items: center;
            padding: .3rem .65rem;
            border-radius: 999px;
            font-size: .8125rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .kpi-state--full { background: #fcebee; color: #952b3d; }
        .kpi-state--filling { background: #fff3d6; color: #784900; }
        .kpi-state--room { background: #e4f5eb; color: #165d3b; }
        .kpi-state--open { background: #eef2f7; color: #40516a; }

        /* The three activity figures sit side by side and keep their labels
           under the numbers. */
        .kpi-counts {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin: 14px 0 6px;
        }

        .kpi-count {
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
        }

        .kpi-count strong {
            display: block;
            font-family: "Poppins", sans-serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--navy);
            font-variant-numeric: tabular-nums;
        }

        .kpi-count span {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            color: var(--muted);
        }

        .kpi-note {
            margin: 0;
            padding: 0 20px 18px;
            font-size: 12.5px;
            line-height: 1.65;
            color: var(--muted);
        }

        .kpi-notes {
            margin: 0;
            padding: 0 20px 18px 20px;
            font-size: 12.5px;
            line-height: 1.65;
            color: #4a4a5a;
        }

        .kpi-notes li {
            margin-bottom: 9px;
        }

        .kpi-notes li:last-child {
            margin-bottom: 0;
        }

        [dir="rtl"] .kpi-notes {
            padding: 0 20px 18px 20px;
        }

        .kpi-quiet-when {
            font-size: 12px;
            color: var(--muted);
            white-space: nowrap;
        }

        @media (max-width: 640px) {
            .kpi-counts {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
@endpush

@section('content')
    @php
        $money = function ($minor) {
            return \App\Support\Money::minor($minor);
        };

        $period = $report->from()->translatedFormat('d M Y').' – '.$report->to()->translatedFormat('d M Y');

        $actionLabels = [
            'asked' => __('admin.kpis.action_asked'),
            'paid' => __('admin.kpis.action_paid'),
            'reviewed' => __('admin.kpis.action_reviewed'),
            'notifications' => __('admin.kpis.action_notifications'),
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.kpis.title') }}</h1>
            <p class="page-sub">{{ __('admin.kpis.subtitle', ['from' => $report->from()->translatedFormat('d M Y'), 'to' => $report->to()->translatedFormat('d M Y')]) }}</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.revenue.index', ['from' => $report->fromInput(), 'to' => $report->toInput()]) }}">{{ __('admin.kpis.open_revenue') }}</a>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.kpis.index') }}">
            <label class="visually-hidden" for="from">{{ __('admin.revenue.from') }}</label>
            <input class="form-control filter-control" id="from" name="from" type="date" value="{{ $report->fromInput() }}"
                   aria-label="{{ __('admin.revenue.from') }}">

            <label class="visually-hidden" for="to">{{ __('admin.revenue.to') }}</label>
            <input class="form-control filter-control" id="to" name="to" type="date" value="{{ $report->toInput() }}"
                   aria-label="{{ __('admin.revenue.to') }}">

            <span class="filter-actions">
                @include('admin.inc.search-button')

                @foreach ($presets as $preset)
                    <a class="btn btn-outline-secondary filter-control"
                       href="{{ route('admin.kpis.index', ['from' => $preset['from'], 'to' => $preset['to']]) }}">{{ $preset['label'] }}</a>
                @endforeach
            </span>
        </form>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($moneyTotals['collected']) }}</p>
                <p class="stat-label">{{ __('admin.kpis.came_in') }}</p>
            </div>
            <span class="stat-link">
                {{ trans_choice('admin.revenue.payments_count', $moneyTotals['paid_count'], ['count' => $moneyTotals['paid_count']]) }}
                @if ($moneyTotals['refunded'] > 0)
                    · {{ __('admin.kpis.kept_line', ['amount' => $money($moneyTotals['net'])]) }}
                @endif
            </span>
            <p class="kpi-source">{{ __('admin.kpis.came_in_source', ['period' => $period]) }}</p>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $money($moneyTotals['outstanding']) }}</p>
                <p class="stat-label">{{ __('admin.kpis.still_owed') }}</p>
            </div>
            <span class="stat-link">
                {{ trans_choice('admin.revenue.waiting_count', $moneyTotals['outstanding_count'], ['count' => $moneyTotals['outstanding_count']]) }}
                @if ($moneyTotals['lapsed_count'] > 0)
                    · {{ trans_choice('admin.revenue.lapsed_count', $moneyTotals['lapsed_count'], ['count' => $moneyTotals['lapsed_count']]) }}
                @endif
            </span>
            <p class="kpi-source">{{ __('admin.kpis.still_owed_source') }}</p>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $studentTotals['new'] }}</p>
                <p class="stat-label">{{ __('admin.kpis.new_students') }}</p>
            </div>
            <span class="stat-link">
                {{ trans_choice('admin.kpis.students_on_record', $studentTotals['total'], ['count' => $studentTotals['total']]) }}
                · {{ trans_choice('admin.kpis.on_a_course', $studentTotals['on_a_course'], ['count' => $studentTotals['on_a_course']]) }}
            </span>
            <p class="kpi-source">{{ __('admin.kpis.new_students_source', ['period' => $period]) }}</p>
        </div>

        <div class="stat-card">
            <div>
                <p class="stat-value">{{ $studentTotals['asked'] }}</p>
                <p class="stat-label">{{ __('admin.kpis.asked') }}</p>
            </div>
            <span class="stat-link">
                {{ trans_choice('admin.kpis.asked_waiting', $studentTotals['waiting'], ['count' => $studentTotals['waiting']]) }}
            </span>
            <p class="kpi-source">{{ __('admin.kpis.asked_source', ['period' => $period]) }}</p>
        </div>
    </div>

    <div class="dash-grid">
        <section class="panel">
            <div class="panel-head">
                <h2>{{ __('admin.kpis.courses_title') }}</h2>
                <span class="panel-count">{{ trans_choice('admin.revenue.courses_count', count($courses), ['count' => count($courses)]) }}</span>
            </div>

            @if (empty($courses))
                <div class="empty-state">
                    <strong>{{ __('admin.kpis.courses_empty_title') }}</strong>
                    {{ __('admin.kpis.courses_empty_body') }}
                </div>
            @else
                <p class="kpi-note">{{ __('admin.kpis.courses_caption') }}</p>
                <div class="table-responsive">
                    <table class="table align-middle queue-table table-stack">
                        <colgroup>
                            <col style="width: 42%">
                            <col style="width: 26%">
                            <col style="width: 12%">
                            <col style="width: 20%">
                        </colgroup>
                        <thead>
                        <tr>
                            <th scope="col">{{ __('admin.kpis.th_course') }}</th>
                            <th scope="col">{{ __('admin.kpis.th_places') }}</th>
                            <th scope="col">{{ __('admin.kpis.th_waiting') }}</th>
                            <th scope="col">{{ __('admin.kpis.th_state') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($courses as $row)
                            <tr>
                                <td data-label="{{ __('admin.kpis.th_course') }}">
                                    <a class="name" href="{{ route('admin.courses.edit', $row['id']) }}">{{ $row['name'] }}</a>
                                    <span class="email d-block">{{ $row['trainer'] ?: __('admin.revenue.no_trainer') }}</span>
                                </td>
                                <td data-label="{{ __('admin.kpis.th_places') }}">
                                    <span class="kpi-places">
                                        <span>{{ $row['capacity'] === null ? __('admin.kpis.no_limit') : __('admin.kpis.places_of', ['taken' => $row['taken'], 'capacity' => $row['capacity']]) }}</span>
                                        @if ($row['fill'] !== null)
                                            <span class="kpi-fill-value">{{ $row['fill'] }}%</span>
                                        @endif
                                    </span>
                                    @if ($row['fill'] !== null)
                                        <div class="bar-track"><div class="bar-fill" style="width: {{ $row['fill'] }}%"></div></div>
                                    @endif
                                </td>
                                <td data-label="{{ __('admin.kpis.th_waiting') }}">
                                    @if ($row['waiting'] > 0)
                                        <a href="{{ route('admin.requests.index', ['status' => 'pending', 'course' => $row['id']]) }}"
                                           title="{{ __('admin.kpis.waiting_link') }}">{{ $row['waiting'] }}</a>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('admin.kpis.th_state') }}">
                                    <span class="kpi-state kpi-state--{{ $row['state'] }}">{{ __('admin.kpis.state_'.$row['state']) }}</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="side-stack">
            <section class="panel">
                <div class="panel-head">
                    <h2>{{ __('admin.kpis.activity_title') }}</h2>
                    <a class="panel-link" href="{{ route('admin.students.index') }}">{{ __('admin.dashboard.all_students') }}</a>
                </div>

                <div class="panel-body">
                    <div class="kpi-counts">
                        <div class="kpi-count">
                            <strong>{{ $activity['active'] }}</strong>
                            <span>{{ __('admin.kpis.active') }}</span>
                        </div>
                        <div class="kpi-count">
                            <strong>{{ $activity['quiet'] }}</strong>
                            <span>{{ __('admin.kpis.quiet') }}</span>
                        </div>
                        <div class="kpi-count">
                            <strong>{{ $activity['new'] }}</strong>
                            <span>{{ __('admin.kpis.new_nothing_yet') }}</span>
                        </div>
                    </div>

                    <p class="kpi-note" style="padding: 0 0 10px">{{ __('admin.kpis.activity_caption', ['days' => $activity['window_days']]) }}</p>

                    @if (! empty($activity['quiet_students']))
                        <table class="mini-table">
                            <colgroup>
                                <col>
                                <col style="width: 130px">
                            </colgroup>
                            <thead>
                            <tr>
                                <th>{{ __('admin.kpis.th_last_action') }}</th>
                                <th>{{ __('admin.kpis.th_quiet_for') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($activity['quiet_students'] as $student)
                                <tr>
                                    <td>
                                        <a class="name" href="{{ route('admin.students.showCourses', $student['id']) }}">{{ $student['name'] }}</a>
                                        <span class="email d-block">{{ $student['action'] ? $actionLabels[$student['action']] : __('admin.kpis.action_none') }}</span>
                                    </td>
                                    <td class="kpi-quiet-when">
                                        @if ($student['days'] !== null)
                                            {{ trans_choice('admin.kpis.days_quiet', $student['days'], ['count' => $student['days']]) }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="empty-state">
                            <strong>{{ __('admin.kpis.quiet_empty_title') }}</strong>
                            {{ __('admin.kpis.quiet_empty_body') }}
                        </div>
                    @endif

                    <p class="kpi-note" style="padding: 10px 0 0">{{ __('admin.kpis.activity_note') }}</p>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>{{ __('admin.kpis.notes_title') }}</h2>
                </div>

                <ul class="kpi-notes">
                    <li>{{ __('admin.kpis.note_money') }}</li>
                    <li>{{ __('admin.kpis.note_people') }}</li>
                    <li>{{ __('admin.kpis.note_places') }}</li>
                    <li>{{ __('admin.kpis.note_activity') }}</li>
                    <li>{{ __('admin.kpis.note_left_out') }}</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
