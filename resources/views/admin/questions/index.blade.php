@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.course_qa.title') }}</h1>
            <p class="page-sub">{{ __('admin.course_qa.subtitle') }}</p>
        </div>
    </div>

    <div class="queue-toolbar">
        <form class="filter-bar" method="GET" action="{{ route('admin.questions.index') }}">
            <input class="form-control filter-control filter-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('admin.course_qa.search_placeholder') }}" aria-label="{{ __('admin.course_qa.search_placeholder') }}">
            <span class="filter-actions">
                @include('admin.inc.search-button')
            </span>
        </form>
    </div>

    <section class="panel">
        @if ($questions->isEmpty())
            <div class="empty-state"><strong>{{ __('admin.course_qa.empty') }}</strong></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle queue-table table-stack">
                    {{-- The question is what the page is for, so it takes the
                         room; the controls beside it are a box and two buttons
                         and stay compact. Without this the question column
                         collapses and every word wraps onto its own line. --}}
                    <colgroup>
                        <col style="width: 46%">
                        <col style="width: 12%">
                        <col style="width: 10%">
                        <col style="width: 12%">
                        <col style="width: 20%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.course_qa.th_question') }}</th>
                        <th scope="col">{{ __('admin.course_qa.th_course') }}</th>
                        <th scope="col">{{ __('admin.course_qa.th_asked_by') }}</th>
                        <th scope="col">{{ __('admin.course_qa.th_state') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($questions as $question)
                        <tr>
                            <td data-label="{{ __('admin.course_qa.th_question') }}">
                                <bdi>{{ $question->body }}</bdi>
                                @if ($question->answer !== null)
                                    <span class="text-muted small d-block"><bdi>{{ $question->answer->body }}</bdi></span>
                                    <span class="text-muted small d-block">{{ __('student.course_qa.answer_by', ['name' => $question->answer->authorName()]) }}</span>
                                @endif
                                @if ($question->isHidden())
                                    <span class="text-muted small d-block">{{ __('trainer.course_qa.hidden_note', ['reason' => $question->hidden_reason]) }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('admin.course_qa.th_course') }}">{{ $question->course->name ?? '' }}</td>
                            <td data-label="{{ __('admin.course_qa.th_asked_by') }}">{{ $question->askerName() }}</td>
                            <td data-label="{{ __('admin.course_qa.th_state') }}">
                                <span class="badge {{ $question->answer === null ? 'bg-info text-dark' : 'bg-primary' }}">
                                    {{ $question->answer === null ? __('admin.course_qa.waiting') : __('admin.course_qa.answered') }}
                                </span>
                                <span class="badge {{ $question->isHidden() ? 'bg-danger' : 'bg-secondary' }}">
                                    {{ $question->isHidden() ? __('admin.course_qa.hidden') : __('admin.course_qa.visible') }}
                                </span>
                            </td>
                            <td data-label="{{ __('common.actions') }}" class="actions-cell">
                                <div class="action-group flex-column align-items-stretch">
                                    {{-- The box sits above its button so the
                                         placeholder reads in full; a row of box
                                         and button truncated it. --}}
                                    <form method="POST" action="{{ route('admin.questions.answer', $question->id) }}" class="d-flex flex-column gap-1 mb-1">
                                        @csrf
                                        <label class="visually-hidden" for="answer-{{ $question->id }}">{{ __('admin.course_qa.answer') }}</label>
                                        <input class="form-control form-control-sm" id="answer-{{ $question->id }}" name="body"
                                               type="text" maxlength="4000" required placeholder="{{ __('admin.course_qa.answer_placeholder') }}"
                                               value="{{ optional($question->answer)->body }}">
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('admin.course_qa.submit_answer') }}</button>
                                    </form>
                                    @if ($question->isHidden())
                                        <form method="POST" action="{{ route('admin.questions.show', $question->id) }}" class="d-block">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('admin.course_qa.show') }}</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.questions.hide', $question->id) }}" class="d-flex gap-1">
                                            @csrf
                                            <label class="visually-hidden" for="reason-{{ $question->id }}">{{ __('admin.course_qa.reason') }}</label>
                                            <input class="form-control form-control-sm" id="reason-{{ $question->id }}" name="reason"
                                                   type="text" maxlength="500" required placeholder="{{ __('admin.course_qa.reason_placeholder') }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('admin.course_qa.hide') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.inc.pager', ['rows' => $questions])
        @endif
    </section>
@endsection
