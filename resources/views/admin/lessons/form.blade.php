@extends('admin.layout')
@section('title', $lesson === null ? __('admin.lessons.create_title') : __('admin.lessons.edit_title'))
@php
    $kind = old('kind', $lesson->kind ?? \App\Models\Lesson::KIND_VIDEO);
    $visibility = old('visibility', $lesson->visibility ?? \App\Models\Lesson::VISIBILITY_DRAFT);
    $action = $lesson === null
        ? route('admin.lessons.store', $course)
        : route('admin.lessons.update', [$course, $lesson]);
@endphp
@section('content')
    @include('admin.inc.breadcrumb', ['trail' => [
        ['label' => __('admin.courses.title'), 'url' => route('admin.courses.index')],
        ['label' => $course->name, 'url' => route('admin.lessons.index', $course->id)],
        ['label' => $lesson === null
            ? __('admin.lessons.create_title')
            : __('admin.lessons.edit_title').' ('.$lesson->title.')'],
    ]])

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ $lesson === null ? __('admin.lessons.create_title') : __('admin.lessons.edit_title') }} — <bdi>{{ $course->name }}</bdi></h6>
    </div>

    @include('admin.inc.errors')

    <form method="post" action="{{ $action }}" enctype="multipart/form-data"
          data-upload-guard
          data-upload-limit-video="{{ \App\Support\LessonLimits::videoKilobytes() * 1024 }}"
          data-upload-limit-file="{{ \App\Support\LessonLimits::fileKilobytes() * 1024 }}"
          data-upload-message="{{ __('trainer.lessons.errors.upload_too_large', ['size' => '{size}', 'limit' => '{limit}']) }}">
        @csrf

        <div class="mb-3">
            <label class="form-label" for="title">{{ __('trainer.lessons.field.title') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror"
                   value="{{ old('title', $lesson->title ?? '') }}" maxlength="{{ \App\Models\Lesson::TITLE_MAX }}" required>
            <div class="invalid-feedback">@error('title'){{ implode(' ', $errors->get('title')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="description">{{ __('trainer.lessons.field.description') }}</label>
            <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror"
                   value="{{ old('description', $lesson->description ?? '') }}" maxlength="{{ \App\Models\Lesson::DESCRIPTION_MAX }}">
            <div class="invalid-feedback">@error('description'){{ implode(' ', $errors->get('description')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label d-block">{{ __('trainer.lessons.field.kind') }} <span class="text-danger" aria-hidden="true">*</span></label>
            @foreach($kinds as $option)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="kind" id="kind-{{ $option }}" value="{{ $option }}"
                           @if($kind === $option) checked @endif>
                    <label class="form-check-label" for="kind-{{ $option }}">{{ __('common.lesson_kind.'.$option) }}</label>
                </div>
            @endforeach
        </div>

        <div class="mb-3" data-kind-block="{{ \App\Models\Lesson::KIND_VIDEO }}">
            <label class="form-label" for="video">{{ __('trainer.lessons.field.video') }}</label>
            <input type="file" name="video" id="video" class="form-control @error('video') is-invalid @enderror">
            <div class="form-text">{{ __('trainer.lessons.field.video_hint', ['max' => \App\Support\LessonLimits::videoMegabytes()]) }}</div>
            <div class="invalid-feedback">@error('video'){{ implode(' ', $errors->get('video')) }}@enderror</div>
        </div>

        <div class="mb-3" data-kind-block="{{ \App\Models\Lesson::KIND_FILE }}">
            <label class="form-label" for="file">{{ __('trainer.lessons.field.file') }}</label>
            <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror">
            <div class="form-text">{{ __('trainer.lessons.field.file_hint', ['max' => \App\Support\LessonLimits::fileMegabytes(), 'extensions' => \App\Support\LessonLimits::extensionList()]) }}</div>
            <div class="invalid-feedback">@error('file'){{ implode(' ', $errors->get('file')) }}@enderror</div>
        </div>

        <div class="mb-3" data-kind-block="{{ \App\Models\Lesson::KIND_TEXT }}">
            <label class="form-label" for="body">{{ __('trainer.lessons.field.body') }}</label>
            <textarea name="body" id="body" rows="10" class="form-control @error('body') is-invalid @enderror"
                      maxlength="{{ \App\Models\Lesson::BODY_MAX }}">{{ old('body', $lesson->body ?? '') }}</textarea>
            <div class="invalid-feedback">@error('body'){{ implode(' ', $errors->get('body')) }}@enderror</div>
        </div>

        <div class="mb-3" data-kind-block="{{ \App\Models\Lesson::KIND_EXTERNAL }}">
            <label class="form-label" for="external_url">{{ __('trainer.lessons.field.external') }}</label>
            <input type="url" name="external_url" id="external_url" class="form-control @error('external_url') is-invalid @enderror"
                   value="{{ old('external_url', $lesson->external_url ?? '') }}" maxlength="{{ \App\Models\Lesson::URL_MAX }}"
                   placeholder="https://www.youtube.com/watch?v=...">
            <div class="form-text">{{ __('trainer.lessons.field.external_hint') }}</div>
            <div class="invalid-feedback">@error('external_url'){{ implode(' ', $errors->get('external_url')) }}@enderror</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="visibility">{{ __('trainer.lessons.field.visibility') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="visibility" id="visibility" class="form-select @error('visibility') is-invalid @enderror">
                @foreach($visibilities as $option)
                    <option value="{{ $option }}" @if($visibility === $option) selected @endif>{{ __('common.lesson_visibility.'.$option) }}</option>
                @endforeach
            </select>
            <div class="form-text">{{ __('trainer.lessons.field.visibility_hint') }}</div>
            <div class="invalid-feedback">@error('visibility'){{ implode(' ', $errors->get('visibility')) }}@enderror</div>
        </div>

        @if($lesson !== null && $lesson->hasUpload())
            <p class="form-text">{{ __('admin.lessons.file_help') }} <bdi>{{ $lesson->content_name }}</bdi></p>
        @endif

        <button type="submit" class="btn btn-primary">{{ __('admin.lessons.save') }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.lessons.index', $course) }}">{{ __('admin.lessons.cancel') }}</a>
    </form>

    <script>
        // One block per kind, the same behaviour as the trainer's form.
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

        // The same size guard as the trainer's form: a file above the academy's
        // limit is stopped before it leaves the browser, and the server still
        // refuses it when JavaScript is off.
        (function () {
            var form = document.querySelector('form[data-upload-guard]');

            if (!form) {
                return;
            }

            var limits = {
                video: parseInt(form.getAttribute('data-upload-limit-video'), 10),
                file: parseInt(form.getAttribute('data-upload-limit-file'), 10)
            };
            var template = form.getAttribute('data-upload-message') || '';

            function human(bytes) {
                if (bytes < 1024) {
                    return bytes + ' B';
                }

                if (bytes < 1048576) {
                    return Math.round(bytes / 1024) + ' KB';
                }

                var megabytes = bytes / 1048576;

                return (Math.floor(megabytes) === megabytes ? megabytes : Math.round(megabytes * 10) / 10) + ' MB';
            }

            form.addEventListener('submit', function (event) {
                var picked = document.querySelector('input[name="kind"]:checked');
                var kind = picked ? picked.value : '';
                var limit = limits[kind];

                if (!limit) {
                    return;
                }

                var input = form.querySelector('input[name="' + kind + '"]');

                if (!input || !input.files || !input.files.length) {
                    return;
                }

                var size = input.files[0].size;

                if (size <= limit) {
                    return;
                }

                event.preventDefault();

                var note = input.parentNode.querySelector('[data-upload-error]');

                if (!note) {
                    note = document.createElement('div');
                    note.className = 'invalid-feedback d-block';
                    note.setAttribute('data-upload-error', '');
                    input.parentNode.insertBefore(note, input.nextSibling);
                }

                note.textContent = template
                    .replace('{size}', human(size))
                    .replace('{limit}', human(limit));
                input.focus();
            });

            Array.prototype.forEach.call(form.querySelectorAll('input[type="file"]'), function (input) {
                input.addEventListener('change', function () {
                    var existing = input.parentNode.querySelector('[data-upload-error]');

                    if (existing) {
                        existing.parentNode.removeChild(existing);
                    }
                });
            });
        })();
    </script>
@endsection
