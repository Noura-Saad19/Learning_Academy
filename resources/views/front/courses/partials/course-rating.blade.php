{{--
    The rating on a course card, in the catalog and on the homepage: the
    average, the stars and how many reviews, and it links to the reviews
    section of that course's page.

        @include('front.courses.partials.course-rating', ['course' => $c, 'summary' => $courseRatings[$c->id] ?? null])

    A course nobody has reviewed shows "No reviews yet" as plain text instead:
    a link to a section that would only repeat that sentence leads nowhere, and
    the card should not promise reviews it does not have.
--}}
@php
    $summary = $summary ?? null;
    $average = $summary['average'] ?? null;
    $count = $summary['count'] ?? 0;
@endphp
@if ($average === null)
    <span class="course-rating course-rating-none">{{ __('reviews.course_no_rating') }}</span>
@else
    @php
        $countLabel = trans_choice('reviews.review_count', $count, ['count' => $count]);
    @endphp
    <a class="course-rating"
       href="{{ route('front.show', [$course->category_id, $course->id]) }}#reviews"
       aria-label="{{ __('reviews.course_rating_link', ['average' => number_format($average, 1), 'count' => $countLabel]) }}">
        <span class="course-rating-stars" aria-hidden="true">{{ \App\Models\Review::starsFor($average) }}</span>
        <span class="course-rating-value">{{ number_format($average, 1) }}</span>
        <span class="course-rating-count">{{ $countLabel }}</span>
    </a>
@endif
