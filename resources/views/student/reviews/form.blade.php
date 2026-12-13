@extends('front.layout')

@section('styles')
    <style>
        .review_form {
            border: 1px solid #ececf4;
            background: #fff;
            padding: 30px;
            border-radius: 6px;
        }

        .review_form .review_choice {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .review_form .review_choice .form-check {
            margin: 0;
            padding: 8px 14px;
            border: 1px solid #e3e3ef;
            border-radius: 999px;
        }

        .review_form .review_choice .form-check-input {
            margin-right: 6px;
        }

    </style>
@endsection

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => __('reviews.form_heading', ['course' => $course->name]),
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'My Enrollments', 'url' => route('student.enrollments')],
            ['label' => __('reviews.column_heading')],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    @include('front.inc.errors', ['area' => 'student'])

                    <div class="mb-4">
                        <h3 class="mb-1">{{ $course->name }}</h3>
                        <p class="mb-0">Conduct by {{ $course->Trainer->name }}</p>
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
                        <p class="mb-4">{{ __('reviews.form_intro') }}</p>

                        {{-- an ordinary POST with a token: writing a review changes
                             the database, so it is never a link --}}
                        <form method="post" action="{{ route('student.reviews.store', $course->id) }}">
                            @csrf

                            <div class="form-group">
                                <span class="d-block mb-2" id="rating-label">{{ __('reviews.your_rating') }}</span>
                                <div class="review_choice" role="radiogroup" aria-labelledby="rating-label">
                                    @for ($rating = 1; $rating <= 5; $rating++)
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="rating"
                                                   id="rating-{{ $rating }}" value="{{ $rating }}" required
                                                   @if ((string) form_old('student', 'rating', $review->rating ?? '') === (string) $rating) checked @endif>
                                            <label class="form-check-label" for="rating-{{ $rating }}">
                                                {{ __('reviews.rating_choice', ['rating' => $rating]) }}
                                            </label>
                                        </div>
                                    @endfor
                                </div>
                            </div>

                            <div class="form-group mt-4">
                                <label for="body" class="mb-2">{{ __('reviews.your_review') }}</label>
                                <textarea class="form-control @error('body', 'student') is-invalid @enderror" name="body" placeholder="{{ __('placeholders.review') }}" id="body"
                                          rows="6" maxlength="2000" required
                                          aria-describedby="body-hint">{{ form_old('student', 'body', $review->body ?? '') }}</textarea>
                                <small class="form-text text-muted" id="body-hint">{{ __('reviews.review_hint') }}</small>
                            </div>

                            <div class="d-flex align-items-center mt-4">
                                <button type="submit" class="btn_1">
                                    {{ $review ? __('reviews.save_review') : __('reviews.send_review') }}
                                </button>
                                <a class="ml-4" href="{{ route('student.enrollments') }}">{{ __('reviews.back_to_enrollments') }}</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
