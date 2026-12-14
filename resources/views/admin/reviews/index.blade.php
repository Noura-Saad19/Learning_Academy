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

        $statusLabels = [
            \App\Models\Review::PENDING => __('reviews.status_pending_short'),
            \App\Models\Review::PUBLISHED => __('reviews.status_published_short'),
            \App\Models\Review::REJECTED => __('reviews.status_rejected_short'),
        ];

        $tabs = [
            \App\Models\Review::PENDING => __('reviews.tab_pending'),
            \App\Models\Review::PUBLISHED => __('reviews.tab_published'),
            \App\Models\Review::REJECTED => __('reviews.tab_rejected'),
            'all' => __('reviews.tab_all'),
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('reviews.admin_heading') }}</h1>
            <p class="page-sub">
                {{ __('reviews.admin_intro', ['pending' => $counts[\App\Models\Review::PENDING], 'total' => $counts['all']]) }}
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="queue-toolbar">
        <nav class="queue-tabs" aria-label="{{ __('reviews.status_filter') }}">
            @foreach ($tabs as $key => $label)
                <a class="queue-tab {{ $status === $key ? 'active' : '' }}"
                   href="{{ route('admin.reviews.index', array_merge(['status' => $key], $carried)) }}">
                    {{ $label }}
                    <span class="queue-tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form class="filter-bar" method="GET" action="{{ route('admin.reviews.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('reviews.search_placeholder') }}" aria-label="{{ __('reviews.search_placeholder') }}">
            @include('shared.filter-selects', ['filters' => $filters])
            <span class="filter-actions">
                @include('admin.inc.search-button')
                @if ($search !== '' || \App\Support\ListFilters::any($filters))
                    <a class="btn btn-outline-secondary filter-control"
                       href="{{ route('admin.reviews.index', ['status' => $status]) }}">{{ __('common.clear') }}</a>
                @endif
            </span>
        </form>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ $tabs[$status] }}</h2>
            <span class="panel-count">{{ trans_choice('reviews.count_choice', $reviews->total(), ['count' => $reviews->total()]) }}</span>
        </div>

        @if ($reviews->isEmpty())
            <div class="empty-state">
                <strong>{{ __('reviews.empty_title') }}</strong>
                @if ($search !== '')
                    {{ __('reviews.empty_search', ['search' => $search]) }}
                    <a href="{{ route('admin.reviews.index', ['status' => $status]) }}">{{ __('reviews.clear_search') }}</a>.
                @elseif (\App\Support\ListFilters::any($filters))
                    {{ __('common.filter.no_match') }}
                    <a href="{{ route('admin.reviews.index', ['status' => $status]) }}">{{ __('common.filter.clear') }}</a>.
                @elseif ($status === \App\Models\Review::PENDING)
                    {{ __('reviews.empty_pending') }}
                    <a href="{{ route('admin.reviews.index', ['status' => 'all']) }}">{{ __('reviews.see_all') }}</a>.
                @elseif ($status === 'all')
                    {{ __('reviews.empty_all') }}
                @else
                    {{ __('reviews.empty_status') }}
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('reviews.column_student') }}</th>
                        <th scope="col">{{ __('reviews.column_course') }}</th>
                        <th scope="col">{{ __('reviews.column_rating') }}</th>
                        <th scope="col">{{ __('reviews.column_review') }}</th>
                        <th scope="col">{{ __('reviews.column_written') }}</th>
                        <th scope="col">{{ __('reviews.column_status') }}</th>
                        <th scope="col" class="text-end">{{ __('reviews.column_decision') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($reviews as $review)
                        @php
                            $writtenAt = $review->created_at ? \Illuminate\Support\Carbon::parse($review->created_at) : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="cell-person">
                                    <span class="avatar">{{ $initials($review->student_name) }}</span>
                                    <span class="cell-person-text">
                                        <a class="name" title="{{ $review->student_name }}"
                                           href="{{ route('admin.students.showCourses', $review->student_id) }}">{{ $review->student_name }}</a>
                                        <span class="email" title="{{ $review->student_email }}">{{ $review->student_email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <a class="cell-course"
                                   href="{{ route('front.show', [$review->category_id, $review->course_id]) }}"
                                   target="_blank" rel="noopener">{{ $review->course_name }}</a>
                            </td>
                            <td>
                                <span class="review-rating" title="{{ __('reviews.rating_label_of_five', ['rating' => $review->rating]) }}">
                                    <span class="review-rating-stars" aria-hidden="true">{{ \App\Models\Review::starsFor($review->rating) }}</span>
                                    <span class="cell-muted">{{ $review->rating }}/5</span>
                                </span>
                            </td>
                            <td>
                                <p class="review-body" title="{{ $review->body }}">{{ \Illuminate\Support\Str::limit($review->body, 140) }}</p>
                            </td>
                            <td class="cell-muted">{{ \App\Support\EmptyValue::of($writtenAt ? $writtenAt->translatedFormat('d M Y') : null) }}</td>
                            <td>
                                <span class="academy-status academy-status--{{ $review->status }}">{{ $statusLabels[$review->status] ?? ucfirst($review->status) }}</span>
                            </td>
                            <td class="text-end actions-cell">
                                @if ($review->status === \App\Models\Review::PENDING)
                                    <div class="action-group">
                                        <form method="POST" action="{{ route('admin.reviews.approve', $review->id) }}">
                                            @csrf
                                            <button type="submit" class="academy-table-action">{{ __('reviews.publish') }}</button>
                                        </form>
                                        {{-- Refusing asks why first: the student reads the
                                             reason, and a refused review cannot be edited, so
                                             the reason is the only thing they can learn from. --}}
                                        <details class="review-refusal">
                                            <summary class="academy-table-action academy-table-action--danger">{{ __('reviews.reject') }}</summary>
                                            <form method="POST" action="{{ route('admin.reviews.reject', $review->id) }}">
                                                @csrf
                                                <label class="form-label" for="reason-{{ $review->id }}">{{ __('reviews.reason_label') }}</label>
                                                <textarea class="form-control form-control-sm" id="reason-{{ $review->id }}"
                                                          name="rejection_reason" rows="3" maxlength="500" required
                                                          placeholder="{{ __('reviews.reason_placeholder') }}"></textarea>
                                                <p class="form-hint">{{ __('reviews.reason_hint') }}</p>
                                                <button type="submit" class="btn btn-sm btn-danger mt-1">{{ __('reviews.confirm_reject') }}</button>
                                            </form>
                                        </details>
                                    </div>
                                @else
                                    <span class="cell-muted">{{ __('reviews.decided') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>


            @include('admin.inc.pager', ['rows' => $reviews])
        @endif
    </section>

@endsection
