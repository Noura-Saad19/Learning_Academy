<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use App\Rules\VideoAddress;
use App\Support\LessonFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The lesson form, which the create and the edit page both post to, in the
 * trainer workspace and in the dashboard.
 *
 * Only the field that belongs to the chosen kind is required: a text lesson has
 * to carry its text, a lesson that points at YouTube has to carry a link the
 * site can play, and an upload has to bring a file the server recognises. The
 * fields for the other kinds are ignored rather than refused, so a trainer who
 * changes their mind and switches the kind does not have to empty the box they
 * had started filling.
 *
 * The upload is checked by its content: `mimetypes` reads the bytes, and the
 * size cap comes from config so the machine running the site decides it. The
 * extension the file is stored under is worked out from that same reading in
 * LessonFiles, never from the name the browser sent.
 */
class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kind = (string) $this->input('kind');

        $rules = [
            'title' => ['required', 'string', 'max:'.Lesson::TITLE_MAX],
            'description' => ['nullable', 'string', 'max:'.Lesson::DESCRIPTION_MAX],
            'kind' => ['required', Rule::in(Lesson::KINDS)],
            'visibility' => ['required', Rule::in(Lesson::VISIBILITIES)],
        ];

        if ($kind === Lesson::KIND_TEXT) {
            $rules['body'] = ['required', 'string', 'max:'.Lesson::BODY_MAX];
        }

        if ($kind === Lesson::KIND_EXTERNAL) {
            $rules['external_url'] = ['required', 'string', 'max:'.Lesson::URL_MAX, new VideoAddress()];
        }

        if ($kind === Lesson::KIND_VIDEO) {
            $rules['video'] = [
                'file',
                'max:'.LessonFiles::maxKilobytes(Lesson::KIND_VIDEO),
                'mimetypes:'.LessonFiles::mimeList(Lesson::KIND_VIDEO),
            ];
        }

        if ($kind === Lesson::KIND_FILE) {
            $rules['file'] = [
                'file',
                'max:'.LessonFiles::maxKilobytes(Lesson::KIND_FILE),
                'mimetypes:'.LessonFiles::mimeList(Lesson::KIND_FILE),
            ];
        }

        return $rules;
    }

    /**
     * An upload kind needs a file, unless the lesson already has one and the
     * field was left empty, which is how a trainer edits a title without
     * uploading the video again.
     *
     * This is checked once the rules above have run, rather than as a
     * `required` rule, because "required" cannot see the lesson being edited:
     * the same field is required for a new lesson and optional for an edit that
     * keeps the file it already has.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $kind = (string) $this->input('kind');

            if (! in_array($kind, Lesson::UPLOAD_KINDS, true)) {
                return;
            }

            $field = $kind === Lesson::KIND_VIDEO ? 'video' : 'file';

            if ($this->hasFile($field)) {
                return;
            }

            $lesson = $this->lesson();

            if ($lesson !== null && $lesson->hasUpload() && $lesson->kind === $kind) {
                return;
            }

            $validator->errors()->add($field, __('trainer.lessons.errors.upload_required', [
                'kind' => __('common.lesson_kind.'.$kind),
            ]));
        });
    }

    /**
     * The names the messages use for the fields whose label is not the column.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => 'lesson notes',
            'external_url' => 'video address',
            'video' => 'video',
            'file' => 'file',
        ];
    }

    /**
     * The lesson being edited, when there is one.
     */
    public function lesson(): ?Lesson
    {
        $id = $this->route('lesson');

        return $id === null ? null : Lesson::find($id);
    }
}
