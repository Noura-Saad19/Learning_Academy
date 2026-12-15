{{-- The course's questions as the trainer answers them. Every student on the
     course reads the answer, so the box says so. --}}
<section class="card" aria-labelledby="trainer-qa-heading">
    <h2 id="trainer-qa-heading">{{ __('trainer.course_qa.title') }}</h2>
    <p class="muted">{{ __('trainer.course_qa.intro') }}</p>

    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($questions as $question)
        <article class="course-row">
            <div>
                <p class="mb-1"><bdi>{{ $question->body }}</bdi></p>
                <p class="muted small mb-2">
                    {{ __('student.course_qa.asked_by', ['name' => $question->askerName()]) }}
                    @if ($question->lesson !== null)
                        &middot; {{ $question->lesson->title }}
                    @endif
                    @if ($question->isHidden())
                        &middot; <span class="pill pill-pending">{{ __('trainer.course_qa.hidden_note', ['reason' => $question->hidden_reason]) }}</span>
                    @endif
                </p>

                @if ($question->answer !== null)
                    <div class="roster-note">
                        <p class="mb-1"><bdi>{{ $question->answer->body }}</bdi></p>
                        <p class="muted small mb-0">{{ __('student.course_qa.answer_by', ['name' => $question->answer->authorName()]) }}</p>
                    </div>
                @endif

                <form class="form-stack" method="post" action="{{ route('trainer.questions.answer', ['course' => $course->id, 'question' => $question->id]) }}">
                    @csrf
                    <label for="answer-{{ $question->id }}">{{ __('trainer.course_qa.answer') }}</label>
                    <textarea id="answer-{{ $question->id }}" name="body" rows="3" maxlength="4000" required
                              placeholder="{{ __('trainer.course_qa.answer_placeholder') }}">{{ old('body', optional($question->answer)->body) }}</textarea>
                    <button class="button button-primary" type="submit">{{ __('trainer.course_qa.submit') }}</button>
                </form>

                <div class="row-actions">
                    @if ($question->isHidden())
                        <form method="post" action="{{ route('trainer.questions.show', ['course' => $course->id, 'question' => $question->id]) }}">
                            @csrf
                            <button class="button button-quiet" type="submit">{{ __('trainer.course_qa.show') }}</button>
                        </form>
                    @else
                        <form class="form-stack" method="post" action="{{ route('trainer.questions.hide', ['course' => $course->id, 'question' => $question->id]) }}">
                            @csrf
                            <label for="reason-{{ $question->id }}">{{ __('trainer.course_qa.reason') }}</label>
                            <input id="reason-{{ $question->id }}" name="reason" type="text" maxlength="500" required
                                   placeholder="{{ __('trainer.course_qa.reason_placeholder') }}">
                            <button class="button button-quiet" type="submit">{{ __('trainer.course_qa.hide') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="empty"><h3>{{ __('trainer.course_qa.no_questions') }}</h3></div>
    @endforelse
</section>
