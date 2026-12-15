@extends('admin.layout')

@php
    // The badge each state wears. The words come from the coupons lang file, so
    // a code reads the same on the list as it does on the form.
    $badges = [
        'live' => 'bg-success',
        'scheduled' => 'bg-info text-dark',
        'expired' => 'bg-danger',
        'used_up' => 'bg-warning text-dark',
        'stopped' => 'bg-secondary',
    ];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.coupons.title') }}</h1>
            <p class="page-sub">{{ __('admin.coupons.subtitle') }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.coupons.create') }}">{{ __('admin.coupons.new') }}</a>
    </div>

    @if ($pending->isNotEmpty())
        {{-- A trainer's code waits here for the academy's answer. Nothing about
             it works until this panel is answered. --}}
        <section class="panel" id="trainer-coupons">
            <div class="panel-head">
                <h2>{{ __('admin.coupons.pending_title') }}</h2>
                <span class="panel-count">{{ trans_choice('admin.coupons.pending_count', $pending->count(), ['count' => $pending->count()]) }}</span>
            </div>
            <p class="text-muted small">{{ __('admin.coupons.pending_intro') }}</p>
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.coupons.th_code') }}</th>
                        <th scope="col">{{ __('admin.coupons.th_trainer') }}</th>
                        <th scope="col">{{ __('admin.coupons.th_value') }}</th>
                        <th scope="col">{{ __('admin.coupons.th_course') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($pending as $coupon)
                        <tr>
                            <td data-label="{{ __('admin.coupons.th_code') }}"><strong dir="ltr">{{ $coupon->code }}</strong></td>
                            <td data-label="{{ __('admin.coupons.th_trainer') }}">{{ $coupon->trainer->name ?? __('admin.coupons.trainer_gone') }}</td>
                            <td data-label="{{ __('admin.coupons.th_value') }}">{{ $coupon->valueLabel() }}</td>
                            <td data-label="{{ __('admin.coupons.th_course') }}">{{ $coupon->course->name ?? __('admin.coupons.all_courses') }}</td>
                            <td data-label="{{ __('common.actions') }}" class="actions-cell">
                                <div class="action-group">
                                    <form method="POST" action="{{ route('admin.coupons.approve', $coupon->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('admin.coupons.approve') }}</button>
                                    </form>
                                    {{-- The reason is asked for in the shared box the
                                         request queue uses, not in the row: the row
                                         carries two buttons, and the box names the
                                         coupon and its trainer. The input stays in
                                         the form for the page without JavaScript,
                                         where it is the field the admin types in. --}}
                                    <form method="POST" action="{{ route('admin.coupons.refuse', $coupon->id) }}"
                                          data-reject-summary="{{ $coupon->code }} · {{ $coupon->trainer->name ?? __('admin.coupons.trainer_gone') }}"
                                          data-reject-note-only
                                          data-reject-note-label="{{ __('admin.coupons.refusal_reason') }}"
                                          data-reject-note-placeholder="{{ __('admin.coupons.refusal_placeholder') }}"
                                          data-reject-note-maxlength="500">
                                        @csrf
                                        <label class="visually-hidden" for="reason-{{ $coupon->id }}">{{ __('admin.coupons.refusal_reason') }}</label>
                                        <input class="form-control form-control-sm" id="reason-{{ $coupon->id }}" name="reason"
                                               type="text" maxlength="500" required data-reject-inline hidden
                                               placeholder="{{ __('admin.coupons.refusal_placeholder') }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" data-reject-open>{{ __('admin.coupons.refuse') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.coupons.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.coupons.search_placeholder') }}" aria-label="{{ __('admin.coupons.search_label') }}">
            {{-- The order the admin chose travels with the search and the
                 filters, so narrowing the list keeps it. --}}
            @if ($sort !== '')
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
            @endif
            @include('shared.filter-selects', ['filters' => $filters, 'native' => true])
            <span class="filter-actions">
                @include('admin.inc.search-button')
                @if ($search !== '' || $status !== '')
                    <a class="btn btn-outline-secondary filter-control"
                       href="{{ route('admin.coupons.index') }}">{{ __('admin.coupons.clear') }}</a>
                @endif
            </span>
        </form>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('admin.coupons.title') }}</h2>
            <span class="panel-count">{{ trans_choice('admin.coupons.count', $coupons->total(), ['count' => $coupons->total()]) }}</span>
        </div>

        @if ($coupons->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.coupons.empty_title') }}</strong>
                @if ($search !== '' || $status !== '')
                    {{ __('admin.coupons.empty_search') }}
                    <a href="{{ route('admin.coupons.index') }}">{{ __('admin.coupons.clear') }}</a>.
                @else
                    {{ __('admin.coupons.empty_body') }}
                    <a href="{{ route('admin.coupons.create') }}">{{ __('admin.coupons.new') }}</a>.
                @endif
            </div>
        @else
            @include('shared.inc.sort-chips', ['columns' => $sortColumns, 'sort' => $sort, 'dir' => $dir])

            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <thead>
                    <tr>
                        @include('shared.inc.sort-th', ['key' => 'code', 'label' => $sortColumns['code'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'value', 'label' => $sortColumns['value'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'course', 'label' => $sortColumns['course'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'uses', 'label' => $sortColumns['uses'], 'sort' => $sort, 'dir' => $dir])
                        @include('shared.inc.sort-th', ['key' => 'expires', 'label' => $sortColumns['expires'], 'sort' => $sort, 'dir' => $dir])
                        <th scope="col">{{ __('admin.coupons.th_state') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($coupons as $coupon)
                        <tr>
                            <td data-label="{{ __('admin.coupons.th_code') }}">
                                <strong dir="ltr">{{ $coupon->code }}</strong>
                                <span class="text-muted small d-block">
                                    {{ $coupon->isTrainerOwned()
                                        ? __('admin.coupons.by_trainer', ['trainer' => $coupon->trainer->name ?? __('admin.coupons.trainer_gone')])
                                        : __('admin.coupons.by_academy') }}
                                </span>
                            </td>
                            <td data-label="{{ __('admin.coupons.th_value') }}">
                                {{ $coupon->valueLabel() }}
                                <span class="text-muted small d-block">{{ $coupon->isPercent() ? __('admin.coupons.type_percent') : __('admin.coupons.type_fixed') }}</span>
                            </td>
                            <td data-label="{{ __('admin.coupons.th_course') }}">
                                {{ $coupon->course->name ?? __('admin.coupons.all_courses') }}
                            </td>
                            <td data-label="{{ __('admin.coupons.th_uses') }}">
                                {{-- The uses that still count: an abandoned payment gives its use back. --}}
                                @if ($coupon->max_uses === null)
                                    {{ trans_choice('admin.coupons.uses_unlimited', $coupon->live_uses_count, ['count' => $coupon->live_uses_count]) }}
                                @else
                                    {{ __('admin.coupons.uses_of', ['used' => $coupon->live_uses_count, 'max' => $coupon->max_uses]) }}
                                @endif
                            </td>
                            <td data-label="{{ __('admin.coupons.th_window') }}">
                                @if ($coupon->starts_at === null && $coupon->expires_at === null)
                                    <span class="text-muted">{{ __('admin.coupons.no_window') }}</span>
                                @else
                                    <span dir="ltr">
                                        {{ $coupon->starts_at ? $coupon->starts_at->translatedFormat('d M Y') : __('admin.coupons.from_now') }}
                                        &rarr;
                                        {{ $coupon->expires_at ? $coupon->expires_at->translatedFormat('d M Y') : __('admin.coupons.no_end') }}
                                    </span>
                                @endif
                            </td>
                            <td data-label="{{ __('admin.coupons.th_state') }}">
                                <span class="badge {{ $badges[$coupon->state()] ?? 'bg-secondary' }}">{{ $coupon->stateLabel() }}</span>
                                @if ($coupon->isTrainerOwned())
                                    <span class="badge {{ ['approved' => 'bg-primary', 'awaiting' => 'bg-info text-dark', 'refused' => 'bg-danger'][$coupon->approvalState()] ?? 'bg-secondary' }}">
                                        {{ __('admin.coupons.approval.'.$coupon->approvalState()) }}
                                    </span>
                                    @if ($coupon->isRefused())
                                        <span class="text-muted small d-block">{{ $coupon->refusal_reason }}</span>
                                    @endif
                                @endif
                            </td>
                            <td data-label="{{ __('common.actions') }}" class="actions-cell">
                                <div class="action-group">
                                    <form method="POST" action="{{ route('admin.coupons.toggle', $coupon->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ $coupon->is_active ? __('admin.coupons.stop') : __('admin.coupons.start') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.coupons.delete', $coupon->id) }}" class="d-inline"
                                          onsubmit="return confirm('{{ __('admin.coupons.confirm_delete', ['code' => $coupon->code]) }}');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $coupons])
        @endif
    </section>

    @include('admin.inc.reject-reason-modal', [
        'boxTitle' => __('admin.coupons.refuse_title'),
        'boxSubtitle' => __('admin.coupons.refuse_subtitle'),
        'boxConfirm' => __('admin.coupons.refuse_confirm'),
        'boxCancel' => __('admin.coupons.refuse_cancel'),
        'boxPreview' => __('admin.coupons.refuse_preview'),
    ])

    {{-- With JavaScript off the box cannot open, so the row keeps the field
         the admin writes the reason in and the form posts as it always did. --}}
    <noscript>
        <style>[data-reject-inline] { display: block !important; }</style>
    </noscript>
@endsection
