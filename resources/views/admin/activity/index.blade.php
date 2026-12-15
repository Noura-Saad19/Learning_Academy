@extends('admin.layout')

@push('styles')
    {{-- The change list is the only part of the dashboard laid out like this,
         so its styles live in their own file instead of in admin.css. --}}
    <link href="{{ \App\Support\Asset::url('css/audit-log.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $withoutSubject = array_diff_key($carried, ['subject_type' => null, 'subject_id' => null]);
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.activity.title') }}</h1>
            <p class="page-sub">{{ __('admin.activity.intro') }}</p>
        </div>
    </div>

    <form class="filter-bar" method="get" action="{{ route('admin.activity.index') }}">
        {{-- The subject stays in the address while the other filters change, so
             narrowing a student's history by action does not lose the student. --}}
        @if ($subjectType !== '' && $subjectId !== null)
            <input type="hidden" name="subject_type" value="{{ $subjectType }}">
            <input type="hidden" name="subject_id" value="{{ $subjectId }}">
        @endif

        @include('shared.filter-selects', ['filters' => $filters])

        <label class="filter-field">
            <span class="filter-label">{{ __('admin.activity.from') }}</span>
            <input class="form-control filter-control" type="date" name="from"
                   value="{{ $from === null ? '' : $from->toDateString() }}">
        </label>

        <label class="filter-field">
            <span class="filter-label">{{ __('admin.activity.to') }}</span>
            <input class="form-control filter-control" type="date" name="to"
                   value="{{ $to === null ? '' : $to->toDateString() }}">
        </label>

        <span class="filter-actions">
            @include('admin.inc.search-button')
            <a class="btn btn-outline-secondary filter-control" href="{{ route('admin.activity.index') }}"
               @if (! $filtered) hidden @endif>{{ __('common.clear') }}</a>
        </span>
    </form>

    @if ($subjectName !== null)
        <p class="audit-subject">
            <span>{{ __('admin.activity.one_subject', ['name' => $subjectName]) }}</span>
            <a href="{{ route('admin.activity.index', $withoutSubject) }}">{{ __('admin.activity.whole_log') }}</a>
        </p>
    @endif

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('admin.activity.heading') }}</h2>
            <span class="panel-count">{{ trans_choice('admin.activity.count', $entries->total(), ['count' => $entries->total()]) }}</span>
        </div>

        @if ($entries->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.activity.empty_title') }}</strong>
                @if ($filtered)
                    {{ __('admin.activity.empty_filtered') }}
                    <a href="{{ route('admin.activity.index') }}">{{ __('common.filter.clear') }}</a>.
                @else
                    {{ __('admin.activity.empty_all') }}
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle audit-table">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.activity.when') }}</th>
                        <th scope="col">{{ __('admin.activity.who') }}</th>
                        <th scope="col">{{ __('admin.activity.kind') }}</th>
                        <th scope="col">{{ __('admin.activity.subject') }}</th>
                        <th scope="col">{{ __('admin.activity.what_changed') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($entries as $entry)
                        @php
                            $changes = $entry->changes ?? [];
                        @endphp
                        <tr>
                            <td class="audit-when">
                                <time datetime="{{ $entry->created_at->toIso8601String() }}">
                                    {{ $entry->created_at->translatedFormat('d M Y, H:i') }}
                                </time>
                            </td>

                            <td class="audit-who">
                                <bdi>{{ \App\Support\EmptyValue::of($entry->admin_name) }}</bdi>
                            </td>

                            <td>
                                <span class="badge audit-action">{{ \App\Support\AuditDisplay::action($entry->action) }}</span>
                            </td>

                            <td class="audit-subject-cell">
                                @if ($entry->subject_type !== null && $entry->subject_id !== null)
                                    <a href="{{ route('admin.activity.index', ['subject_type' => $entry->subject_type, 'subject_id' => $entry->subject_id]) }}">{{ \App\Support\AuditDisplay::subject($entry) }}</a>
                                @else
                                    {{ \App\Support\AuditDisplay::subject($entry) }}
                                @endif
                            </td>

                            <td class="audit-changes-cell">
                                @if ($changes === [])
                                    <span class="cell-muted">{{ __('admin.activity.nothing_listed') }}</span>
                                @else
                                    <details class="audit-entry">
                                        <summary>
                                            <span class="audit-fields">{{ \App\Support\AuditDisplay::summary($changes) }}</span>
                                            <span class="audit-count">{{ trans_choice('admin.activity.field_count', count($changes), ['count' => count($changes)]) }}</span>
                                        </summary>

                                        <dl class="audit-changes">
                                            @foreach ($changes as $field => $pair)
                                                @php
                                                    $before = $pair['old'] ?? null;
                                                    $after = $pair['new'] ?? null;
                                                @endphp
                                                <div class="audit-change">
                                                    <dt>{{ \App\Support\AuditDisplay::field($field) }}</dt>
                                                    <dd class="audit-values">
                                                        @if ($before !== null && $after !== null)
                                                            <span class="audit-value audit-value-old"><bdi>{{ \App\Support\AuditDisplay::value($before) }}</bdi></span>
                                                            <span class="audit-sep" aria-hidden="true"></span>
                                                            <span class="audit-value audit-value-new"><bdi>{{ \App\Support\AuditDisplay::value($after) }}</bdi></span>
                                                        @elseif ($before !== null)
                                                            <span class="audit-was">{{ __('admin.activity.was') }}</span>
                                                            <span class="audit-value audit-value-old"><bdi>{{ \App\Support\AuditDisplay::value($before) }}</bdi></span>
                                                        @else
                                                            <span class="audit-value audit-value-new"><bdi>{{ \App\Support\AuditDisplay::value($after) }}</bdi></span>
                                                        @endif
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $entries])
        @endif
    </section>
@endsection
