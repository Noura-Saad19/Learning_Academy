{{--
    One published review, as a card.

        @include('front.courses.partials.review-card', ['review' => $review])

    The circle carries the student's photo when there is one and their initials
    when there is not. Students have no photo on file today, so it is the
    initials; the card does not have to change the day one is added.
--}}
@php
    $student = $review->student;
    $initials = '';

    foreach (array_slice(preg_split('/\s+/', trim((string) $student->name)), 0, 2) as $part) {
        $initials .= mb_substr($part, 0, 1);
    }

    $photo = $student->img ?? null;
@endphp
<article class="review-card">
    <header class="review-card-head">
        <span class="review-avatar">
            @if ($photo)
                <img src="{{ asset('uploads/students/'.$photo) }}" alt="{{ $student->name }}">
            @else
                <span aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
            @endif
        </span>
        <span class="review-who">
            <span class="review-name">{{ $student->name }}</span>
            <span class="review-date">{{ $review->created_at->translatedFormat('d M Y') }}</span>
        </span>
        <span class="review-card-stars" role="img"
              aria-label="{{ __('reviews.rating_label_of_five', ['rating' => $review->rating]) }}">
            <span aria-hidden="true">{{ $review->stars }}</span>
        </span>
    </header>
    <p class="review-text">{{ $review->body }}</p>
</article>
