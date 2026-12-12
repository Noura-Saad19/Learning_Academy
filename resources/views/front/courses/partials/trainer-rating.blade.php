{{--
    A trainer's rating, taken from the published reviews of every course they
    teach. Path: resources/views/front/courses/partials/trainer-rating.blade.php

    The course page and the course cards on a category page both show it, so it
    is written once here:

        @include('front.courses.partials.trainer-rating', ['summary' => $trainerRatings[$c->trainer_id] ?? null])

    A trainer nobody has reviewed yet says so rather than showing a zero: no
    reviews is not the same as a bad rating.
--}}
@php
    $summary = $summary ?? null;
    $average = $summary['average'] ?? null;
    $count = $summary['count'] ?? 0;
@endphp
<span class="trainer-rating">
    @if ($average === null)
        <span class="trainer-rating-none">{{ __('reviews.trainer_no_rating') }}</span>
    @else
        <span class="trainer-rating-stars" aria-hidden="true">{{ \App\Models\Review::starsFor($average) }}</span>
        <span class="trainer-rating-value">{{ number_format($average, 1) }}</span>
        <span class="trainer-rating-count">{{ trans_choice('reviews.review_count', $count, ['count' => $count]) }}</span>
    @endif
</span>
