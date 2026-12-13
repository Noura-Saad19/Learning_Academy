@extends('trainer.layout')
@section('title', $lesson === null ? __('trainer.lessons.create_title') : __('trainer.lessons.edit_title'))
@php
    // Every field on this form carries its own message under it, so the layout
    // prints only what is left in one box at the top.
    view()->share('inlineFields', ['title', 'description', 'kind', 'visibility', 'body', 'external_url', 'video', 'file']);

    $kind = old('kind', $lesson->kind ?? \App\Models\Lesson::KIND_VIDEO);
    $visibility = old('visibility', $lesson->visibility ?? \App\Models\Lesson::VISIBILITY_DRAFT);
    $action = $lesson === null
        ? route('trainer.lessons.store', $course)
        : route('trainer.lessons.update', [$course, $lesson]);
@endphp
@section('content')
    <a class="back-link" href="{{ route('trainer.lessons.index', $course) }}">{{ __('trainer.lessons.back') }}</a>
    <section class="hero">
        <div>
            <p class="eyebrow">{{ __('trainer.lessons.eyebrow') }}</p>
            <h1>{{ $lesson === null ? __('trainer.lessons.create_title') : __('trainer.lessons.edit_title') }}</h1>
            <p>{{ __('trainer.lessons.form_intro') }}</p>
        </div>
        <span class="pill pill-light"><bdi>{{ $course->name }}</bdi></span>
    </section>
    {{-- enctype, because two of the four kinds carry a file. Every state change
         on this page is a POST with the CSRF token, like the rest of the site. --}}
    <form class="card settings form-stack" method="post" action="{{ $action }}" enctype="multipart/form-data">
        @csrf

        <label for="title">{{ __('trainer.lessons.field.title') }} *</label>
        <input id="title" name="title" value="{{ old('title', $lesson->title ?? '') }}" maxlength="{{ \App\Models\Lesson::TITLE_MAX }}"
               required @error('title') aria-invalid="true" @enderror>
        @error('title')<span class="field-error">{{ implode(' ', $errors->get('title')) }}</span>@enderror

        <label for="description">{{ __('trainer.lessons.field.description') }}</label>
        <input id="description" name="description" value="{{ old('description', $lesson->description ?? '') }}"
               maxlength="{{ \App\Models\Lesson::DESCRIPTION_MAX }}" @error('description') aria-invalid="true" @enderror>
        <span class="field-hint">{{ __('trainer.lessons.field.description_hint') }}</span>
        @error('description')<span class="field-error">{{ implode(' ', $errors->get('description')) }}</span>@enderror

        <fieldset class="kind-choices">
            <legend>{{ __('trainer.lessons.field.kind') }} *</legend>
            @foreach($kinds as $option)
                <label class="kind-choice">
                    <input type="radio" name="kind" value="{{ $option }}" @if($kind === $option) checked @endif>
                    <span>{{ __('common.lesson_kind.'.$option) }}</span>
                </label>
            @endforeach
        </fieldset>
        @error('kind')<span class="field-error">{{ implode(' ', $errors->get('kind')) }}</span>@enderror

        {{-- One block per kind. Without JavaScript all four are visible and each
             is named for its kind; the small script at the bottom hides the
             three that do not belong to the chosen one. --}}
        <div data-kind-block="{{ \App\Models\Lesson::KIND_VIDEO }}">
            <label for="video">{{ __('trainer.lessons.field.video') }} *</label>
            @if($lesson !== null && $lesson->hasUpload() && $lesson->kind === \App\Models\Lesson::KIND_VIDEO)
                <span class="field-hint">{{ __('trainer.lessons.field.current_file', ['name' => $lesson->content_name]) }}</span>
            @endif
            <input id="video" name="video" type="file" @error('video') aria-invalid="true" @enderror>
            <span class="field-hint">{{ __('trainer.lessons.field.video_hint', ['max' => \App\Support\LessonLimits::videoMegabytes()]) }}</span>
            @error('video')<span class="field-error">{{ implode(' ', $errors->get('video')) }}</span>@enderror
        </div>

        <div data-kind-block="{{ \App\Models\Lesson::KIND_FILE }}">
            <label for="file">{{ __('trainer.lessons.field.file') }} *</label>
            @if($lesson !== null && $lesson->hasUpload() && $lesson->kind === \App\Models\Lesson::KIND_FILE)
                <span class="field-hint">{{ __('trainer.lessons.field.current_file', ['name' => $lesson->content_name]) }}</span>
            @endif
            <input id="file" name="file" type="file" @error('file') aria-invalid="true" @enderror>
            <span class="field-hint">{{ __('trainer.lessons.field.file_hint', ['max' => \App\Support\LessonLimits::fileMegabytes(), 'extensions' => \App\Support\LessonLimits::extensionList()]) }}</span>
            @error('file')<span class="field-error">{{ implode(' ', $errors->get('file')) }}</span>@enderror
        </div>

        <div data-kind-block="{{ \App\Models\Lesson::KIND_TEXT }}">
            <label for="body">{{ __('trainer.lessons.field.body') }} *</label>
            <textarea id="body" name="body" rows="10" maxlength="{{ \App\Models\Lesson::BODY_MAX }}" @error('body') aria-invalid="true" @enderror>{{ old('body', $lesson->body ?? '') }}</textarea>
            <span class="field-hint">{{ __('trainer.lessons.field.body_hint') }}</span>
            @error('body')<span class="field-error">{{ implode(' ', $errors->get('body')) }}</span>@enderror
        </div>

        <div data-kind-block="{{ \App\Models\Lesson::KIND_EXTERNAL }}">
            <label for="external_url">{{ __('trainer.lessons.field.external') }} *</label>
            <input id="external_url" name="external_url" type="url" inputmode="url"
                   value="{{ old('external_url', $lesson->external_url ?? '') }}"
                   maxlength="{{ \App\Models\Lesson::URL_MAX }}" placeholder="https://www.youtube.com/watch?v=..."
                   @error('external_url') aria-invalid="true" @enderror>
            <span class="field-hint">{{ __('trainer.lessons.field.external_hint') }}</span>
            @error('external_url')<span class="field-error">{{ implode(' ', $errors->get('external_url')) }}</span>@enderror
        </div>

        <label for="visibility">{{ __('trainer.lessons.field.visibility') }} *</label>
        <select id="visibility" name="visibility" @error('visibility') aria-invalid="true" @enderror>
            @foreach($visibilities as $option)
                <option value="{{ $option }}" @if($visibility === $option) selected @endif>{{ __('common.lesson_visibility.'.$option) }}</option>
            @endforeach
        </select>
        <span class="field-hint">{{ __('trainer.lessons.field.visibility_hint') }}</span>
        @error('visibility')<span class="field-error">{{ implode(' ', $errors->get('visibility')) }}</span>@enderror

        <div class="form-actions">
            <button type="submit" class="button button-primary">{{ __('trainer.lessons.field.save') }}</button>
            <a class="button button-quiet" href="{{ route('trainer.lessons.index', $course) }}">{{ __('common.cancel') }}</a>
        </div>
    </form>
    <script>
        // Show only the block that belongs to the chosen kind. The blocks are
        // all in the page and all named, so a trainer without JavaScript still
        // sees every field and the server reads only the one for the kind.
        (function () {
            var radios = document.querySelectorAll('input[name="kind"]');
            var blocks = document.querySelectorAll('[data-kind-block]');

            function show() {
                var picked = document.querySelector('input[name="kind"]:checked');
                Array.prototype.forEach.call(blocks, function (block) {
                    block.hidden = !picked || block.getAttribute('data-kind-block') !== picked.value;
                });
            }

            Array.prototype.forEach.call(radios, function (radio) {
                radio.addEventListener('change', show);
            });

            show();
        })();
    </script>
@endsection
