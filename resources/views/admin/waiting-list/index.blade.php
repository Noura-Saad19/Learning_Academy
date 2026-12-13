@extends('admin.layout')

@section('content')

    @php
        $initials = function ($name) {
            $parts = preg_split('/\s+/', trim((string) $name));
            $letters = '';

            foreach (array_slice($parts, 0, 2) as $part) {
                $letters .= mb_substr($part, 0, 1);
            }

            return mb_strtoupper($letters);
        };

        $stateLabels = __('waiting_list.states');
        $sourceLabels = __('waiting_list.sources');

        $carried = $course !== '' ? ['course' => $course] : [];
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('admin.waiting.title') }}</h1>
            <p class="page-sub">{{ __('admin.waiting.subtitle') }}</p>
        </div>
    </div>

    <div class="queue-toolbar">
        {{-- The tabs are the same list the queue is worked from: who is in it,
             what happened to the offers nobody took, and who left. --}}
        <nav class="queue-tabs" aria-label="{{ __('admin.waiting.title') }}">
            @foreach ($states as $key => $label)
                <a class="queue-tab {{ $state === $key ? 'active' : '' }}" @if($state === $key) aria-current="page" @endif
                   href="{{ route('admin.waiting-list.index', array_merge(['state' => $key], $carried)) }}">
                    {{ $label }}
                    <span class="queue-tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form class="filter-bar" method="GET" action="{{ route('admin.waiting-list.index') }}">
            <input type="hidden" name="state" value="{{ $state }}">
            @include('shared.filter-selects', ['filters' => $filters])
            <span class="filter-actions">
                @include('admin.inc.search-button')
                <a class="btn btn-outline-secondary filter-control" href="{{ route('admin.waiting-list.index', ['state' => $state]) }}">{{ __('admin.requests.clear') }}</a>
            </span>
        </form>
    </div>

    @if ($queues->isEmpty())
        <section class="panel">
            <div class="empty-state">
                <strong>{{ __('admin.waiting.empty_title') }}</strong>
                {{ __('admin.waiting.empty_body') }}
            </div>
        </section>
    @else
        @foreach ($queues as $courseId => $entries)
            @php
                $course = $entries->first()->course;
                $inQueue = $entries->filter(fn ($entry) => $entry->isInQueue())->count();
                $placesLeft = $course !== null ? $course->placesLeft() : null;
            @endphp

            <section class="panel">
                <div class="panel-head">
                    <div>
                        <h2>{{ optional($course)->name }}</h2>
                        <span class="panel-count">
                            {{ __('admin.waiting.queue_count', ['count' => $inQueue]) }}
                            @if ($course !== null && $course->capacity !== null)
                                &middot;
                                {{ $placesLeft === 0 ? __('admin.waiting.full') : trans_choice('common.places_left', $placesLeft, ['count' => $placesLeft]) }}
                            @endif
                            @if ($course !== null && $course->isArchived())
                                <span class="academy-status">{{ __('admin.courses.archived_badge') }}</span>
                            @endif
                        </span>
                    </div>

                    {{-- The queue is offered automatically when a place opens. This
                         button is for the place an admin can see is free and does
                         not want to wait for the next sweep to hand over. --}}
                    <form method="POST" action="{{ route('admin.waiting-list.offer', $courseId) }}">
                        @csrf
                        <button type="submit" class="academy-table-action">{{ __('admin.waiting.offer_next') }}</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-stack">
                        <thead>
                        <tr>
                            <th scope="col">{{ __('admin.waiting.th_position') }}</th>
                            <th scope="col">{{ __('admin.waiting.th_student') }}</th>
                            <th scope="col">{{ __('admin.waiting.th_joined') }}</th>
                            <th scope="col">{{ __('admin.waiting.th_source') }}</th>
                            <th scope="col">{{ __('admin.waiting.th_state') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('admin.waiting.th_actions') }}</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td data-label="{{ __('admin.waiting.th_position') }}">
                                    {{ $positions[$entry->id] ?? \App\Support\EmptyValue::DASH }}
                                </td>
                                <td data-label="{{ __('admin.waiting.th_student') }}">
                                    <div class="cell-person">
                                        <span class="avatar">{{ $initials(optional($entry->student)->name) }}</span>
                                        <span class="cell-person-text">
                                            @if ($entry->student !== null)
                                                <a class="name" href="{{ route('admin.students.showCourses', $entry->student->id) }}">{{ $entry->student->name }}</a>
                                                <span class="email">{{ $entry->student->email }}</span>
                                                @if ($entry->student->archived_at)
                                                    <span class="academy-status">{{ __('admin.badges.archived_student') }}</span>
                                                @endif
                                            @else
                                                <span class="cell-muted">{{ \App\Support\EmptyValue::DASH }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="cell-muted" data-label="{{ __('admin.waiting.th_joined') }}">
                                    {{ $entry->joined_at ? $entry->joined_at->translatedFormat('d M Y, H:i') : \App\Support\EmptyValue::DASH }}
                                    @if ($entry->ended_at)
                                        <span class="waiting">{{ __('waiting_list.student.ended_on', ['date' => $entry->ended_at->translatedFormat('d M Y')]) }}</span>
                                    @endif
                                </td>
                                <td class="cell-muted" data-label="{{ __('admin.waiting.th_source') }}">
                                    {{ $sourceLabels[$entry->source] ?? $entry->source }}
                                </td>
                                <td data-label="{{ __('admin.waiting.th_state') }}">
                                    <span class="academy-status academy-status--{{ $entry->status }}">{{ $stateLabels[$entry->status] ?? $entry->status }}</span>
                                    @if ($entry->status === \App\Models\WaitingListEntry::OFFERED && $entry->offer_expires_at)
                                        <span class="waiting">{{ __('admin.waiting.deadline', ['deadline' => $entry->offer_expires_at->translatedFormat('d M Y, H:i')]) }}</span>
                                    @endif
                                </td>
                                <td class="text-end actions-cell" data-label="{{ __('admin.waiting.th_actions') }}">
                                    @if ($entry->isInQueue())
                                        <form method="POST" action="{{ route('admin.waiting-list.remove', $entry->id) }}"
                                              onsubmit="return confirm('{{ __('admin.waiting.remove_confirm') }}');">
                                            @csrf
                                            <button type="submit" class="academy-table-action academy-table-action--danger">{{ __('admin.waiting.remove') }}</button>
                                        </form>
                                    @else
                                        <span class="cell-muted">{{ \App\Support\EmptyValue::DASH }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @endif

@endsection
