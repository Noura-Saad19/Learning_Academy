@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.certificates.title') }}</h1>
            <p class="page-sub">{{ __('admin.certificates.subtitle', ['count' => number_format($total)]) }}</p>
        </div>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.certificates.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.certificates.search_placeholder') }}"
                   aria-label="{{ __('admin.certificates.search_placeholder') }}">
            <select class="form-select filter-control" name="state" aria-label="{{ __('common.status_label') }}">
                <option value="">{{ __('admin.certificates.state_all') }}</option>
                @foreach (['valid', 'withdrawn', 'superseded'] as $option)
                    <option value="{{ $option }}" @if ($state === $option) selected @endif>
                        {{ __('admin.certificates.state_'.$option) }}
                    </option>
                @endforeach
            </select>
            <span class="filter-actions">
                @include('admin.inc.search-button')
                <a class="btn btn-outline-secondary filter-control"
                   href="{{ route('admin.certificates.export', array_filter(['q' => $search, 'state' => $state], fn ($value) => $value !== '')) }}">
                    {{ __('admin.exports.button') }}
                </a>
            </span>
        </form>
    </div>

    <section class="panel">
        @if ($certificates->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.certificates.empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    <colgroup>
                        <col style="width: 24%">
                        <col style="width: 26%">
                        <col style="width: 18%">
                        <col style="width: 16%">
                        <col style="width: 16%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.certificates.th_student') }}</th>
                        <th scope="col">{{ __('admin.certificates.th_course') }}</th>
                        <th scope="col">{{ __('admin.certificates.th_serial') }}</th>
                        <th scope="col">{{ __('admin.certificates.th_issued_at') }}</th>
                        <th scope="col">{{ __('common.status_label') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($certificates as $certificate)
                        <tr>
                            <td data-label="{{ __('admin.certificates.th_student') }}">{{ $certificate->student_name }}</td>
                            <td data-label="{{ __('admin.certificates.th_course') }}">{{ $certificate->course_name }}</td>
                            <td data-label="{{ __('admin.certificates.th_serial') }}" dir="ltr">{{ $certificate->code() }}</td>
                            <td data-label="{{ __('admin.certificates.th_issued_at') }}">
                                {{ $certificate->issued_at?->format('Y-m-d') }}
                            </td>
                            <td data-label="{{ __('common.status_label') }}">
                                {{ __('admin.certificates.state_'.$certificate->state()) }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $certificates])
        @endif
    </section>
@endsection
