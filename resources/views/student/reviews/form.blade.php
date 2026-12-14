@extends('front.layout')

@section('styles')
    <style>
        .review_form {
            border: 1px solid #ececf4;
            background: #fff;
            padding: 30px;
            border-radius: 6px;
        }

    </style>
@endsection

@section('content')
    @include('student.partials.breadcrumb', [
        'heading' => __('reviews.form_heading', ['course' => $course->displayName()]),
        'crumbs' => [
            ['label' => __('student.crumb_enrollments'), 'url' => route('student.enrollments')],
            ['label' => __('reviews.column_heading')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    @include('front.inc.errors')

                    <div class="mb-4">
                        <h3 class="mb-1">{{ $course->displayName() }}</h3>
                        <p class="mb-0">{{ __('reviews.taught_by', ['trainer' => $course->Trainer->name]) }}</p>
                    </div>

                    @if ($review)
                        <p class="mb-4">
                            <span class="academy-status academy-status--{{ $review->status }}">
                                @switch($review->status)
                                    @case(\App\Models\Review::PENDING)
                                        {{ __('reviews.status_pending') }}
                                        @break
                                    @case(\App\Models\Review::PUBLISHED)
                                        {{ __('reviews.status_published') }}
                                        @break
                                    @default
                                        {{ __('reviews.status_rejected') }}
                                @endswitch
                            </span>
                        </p>
                    @endif

                    <div class="review_form">
                        <h4 class="mb-2">{{ $review ? __('reviews.edit_review') : __('reviews.write_review') }}</h4>
                        <p class="mb-2">{{ __('reviews.form_intro') }}</p>
                        {{-- What the academy refuses, said before the box rather than
                             after a refusal: a rule nobody was told is not a rule. --}}
                        <p class="mb-4">{{ __('reviews.moderation_rule') }}</p>

                        {{-- an ordinary POST with a token: writing a review changes
                             the database, so it is never a link --}}
                        <form method="post" action="{{ route('student.reviews.store', $course->id) }}">
                            @csrf

                            <div class="form-group">
                                <span class="d-block mb-2" id="rating-label">{{ __('reviews.your_rating') }}</span>
                                {{-- Five stars, one radio behind each: the form still posts a
                                     single `rating` of 1 to 5, but the choice is drawn as
                                     stars rather than five labelled buttons. The stars run
                                     1 to 5 in the markup, which is the order the arrow keys
                                     walk through them; the stylesheet draws the row the other
                                     way round in Arabic so the first star is the first one
                                     read. Each star carries its number for a screen reader. --}}
                                <div class="review_rating" role="radiogroup" aria-labelledby="rating-label">
                                    @for ($rating = 1; $rating <= 5; $rating++)
                                        <input class="review_rating-input" type="radio" name="rating"
                                               id="rating-{{ $rating }}" value="{{ $rating }}" required
                                               @if ((string) old('rating', $review->rating ?? '') === (string) $rating) checked @endif>
                                        <label class="review_rating-star" for="rating-{{ $rating }}">
                                            <span class="review_rating-glyph" aria-hidden="true">★</span>
                                            <span class="sr-only">{{ __('reviews.rating_choice', ['rating' => $rating]) }}</span>
                                        </label>
                                    @endfor
                                </div>
                            </div>

                            <div class="form-group mt-4">
                                <label for="body" class="mb-2">{{ __('reviews.your_review') }}</label>
                                <textarea class="form-control @error('body') is-invalid @enderror" name="body" placeholder="{{ __('placeholders.review') }}" id="body"
                                          rows="6" maxlength="2000" required
                                          aria-describedby="body-hint">{{ old('body', $review->body ?? '') }}</textarea>
                                <small class="form-text text-muted" id="body-hint">{{ __('reviews.review_hint') }}</small>
                            </div>

                            <div class="d-flex align-items-center mt-4">
                                <button type="submit" class="btn_1">
                                    {{ $review ? __('reviews.save_review') : __('reviews.send_review') }}
                                </button>
                                <a class="review_form_back" href="{{ route('student.enrollments') }}">{{ __('reviews.back_to_enrollments') }}</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
