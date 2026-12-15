{{-- The course's questions, and the answer to each. Every approved student on
     the course reads this; there is no private thread between one student and
     the trainer, which is the shape the academy asked for. --}}
<section class="section_padding pt-0" aria-labelledby="course-qa-heading">
    <div class="container">
        <div class="card">
            <div class="card-body">
                <h4 class="mb-1" id="course-qa-heading">{{ __('student.course_qa.title') }}</h4>
                <p class="text-muted">{{ __('student.course_qa.intro') }}</p>

                @if (session('status'))
                    <p class="alert alert-success" role="status">{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @forelse ($questions as $question)
                    <div class="qa-item" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
                        <p class="mb-1">
                            <bdi>{{ $question->body }}</bdi>
                        </p>
                        <p class="text-muted small mb-2">
                            {{ __('student.course_qa.asked_by', ['name' => $question->askerName()]) }}
                            @if ($question->lesson !== null)
                                &middot; {{ $question->lesson->title }}
                            @endif
                            @if ($question->isHidden())
                                &middot; <strong class="text-danger">{{ __('student.course_qa.hidden') }}</strong>
                            @endif
                        </p>
                        @if ($question->answer !== null)
                            <div class="qa-answer">
                                <p class="mb-1"><bdi>{{ $question->answer->body }}</bdi></p>
                                <p class="text-muted small mb-0">
                                    {{ __('student.course_qa.answer_by', ['name' => $question->answer->authorName()]) }}
                                </p>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">{{ __('student.course_qa.no_questions') }}</p>
                @endforelse

                <form class="qa-form" method="post" action="{{ route('student.courses.questions.store', $course->id) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="qa-body">{{ __('student.course_qa.ask') }}</label>
                        <textarea class="form-control @error('body') is-invalid @enderror" id="qa-body" name="body"
                                  rows="3" maxlength="2000" required
                                  placeholder="{{ __('student.course_qa.placeholder') }}">{{ old('body') }}</textarea>
                        <div class="invalid-feedback" id="qa-body-error">@error('body'){{ implode(' ', $errors->get('body')) }}@enderror</div>
                    </div>
                    <div class="mb-3">
                        {{-- The field's words live on the select: as its accessible
                             name, and as the first option, which is what a native
                             select shows while nothing is chosen. A visible label
                             above it said the same sentence a second time. --}}
                        <select class="form-control" id="qa-lesson" name="lesson_id" data-native-select
                                aria-label="{{ __('student.course_qa.lesson_tag') }}">
                            <option value="">{{ __('student.course_qa.lesson_tag') }}</option>
                            @foreach ($lessons as $lesson)
                                <option value="{{ $lesson->id }}" @if ((string) old('lesson_id') === (string) $lesson->id) selected @endif>{{ $lesson->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="button button-contactForm btn_1" type="submit">{{ __('student.course_qa.submit') }}</button>
                </form>
            </div>
        </div>
    </div>
</section>
