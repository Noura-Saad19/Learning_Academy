<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use App\Rules\VideoAddress;
use App\Support\LessonFiles;
use App\Support\LessonLimits;
use App\Support\ServerUploadLimits;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use RuntimeException;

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
 * The upload is checked by its content: the type is read from the bytes, and
 * the size cap and the accepted types are the academy's own limits, read
 * through App\Support\LessonLimits, so changing them on the settings page
 * changes what this form accepts with no file edited. The extension the file is
 * stored under is worked out from that same reading in LessonFiles, never from
 * the name the browser sent.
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
            // The upload rule below does the whole check, including the two
            // ways a file can fail before the application sees it. Laravel's
            // own `file` rule is not beside it: on a file PHP refused it answers
            // "The file failed to upload", which is both vague and untrue, and
            // the trainer would read it next to the sentence that says what
            // really happened.
            $rules['video'] = [$this->upload(Lesson::KIND_VIDEO)];
        }

        if ($kind === Lesson::KIND_FILE) {
            $rules['file'] = [$this->upload(Lesson::KIND_FILE)];
        }

        return $rules;
    }

    /**
     * The upload rule for one kind of lesson.
     *
     * It reads the limits at the moment the form is validated, not when the
     * class was written, so a limit saved on the settings page applies to the
     * very next upload. The size message names the file and the limit in the
     * units a person thinks in, and the type message names the extensions the
     * academy accepts, because "the file must be one of the accepted types"
     * leaves a trainer guessing.
     */
    private function upload(string $kind): Closure
    {
        return function ($attribute, $value, $fail) use ($kind) {
            if (! $value instanceof UploadedFile) {
                return;
            }

            // PHP refused the file before the application ever saw its bytes:
            // `upload_max_filesize` is smaller than the file. The trainer chose
            // a file, so telling them one is missing would be a lie.
            if (in_array($value->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $fail($this->serverLimitMessage($kind));

                return;
            }

            // Any other way the upload can fail before it reaches the disk -
            // a partial transfer, no temporary directory, a file larger than
            // the form said - is still about this file, and saying so is
            // better than a sentence that could be about anything.
            if ($value->getError() !== UPLOAD_ERR_OK) {
                $fail(__('trainer.lessons.errors.upload_failed'));

                return;
            }

            $limit = LessonLimits::maxKilobytesFor($kind);
            $size = (int) $value->getSize();

            if ($size > $limit * 1024) {
                $fail(__('trainer.lessons.errors.upload_too_large', [
                    'size' => LessonLimits::humanSize($size),
                    'limit' => LessonLimits::megabytes($limit),
                ]));
            }

            // The same reading the storage step uses, so what the form accepts
            // and what the disk ends up holding cannot disagree: a zip renamed
            // .docx is a zip here as well.
            try {
                LessonFiles::sniff($value, $kind);
            } catch (RuntimeException $exception) {
                $fail(__('trainer.lessons.errors.upload_type', [
                    'extensions' => LessonLimits::extensionList($kind),
                ]));
            }
        };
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

            // A request the server emptied: PHP drops the whole body when it is
            // larger than `post_max_size`, so nothing of the form arrives, not
            // even the kind. A trainer who did choose a file is told that the
            // server refused it for its size, not that they forgot it - and the
            // field the sentence lands under is the one the form opens on.
            if ($this->emptiedByServer()) {
                $field = $kind === Lesson::KIND_FILE ? 'file' : 'video';
                $limitKind = $kind === Lesson::KIND_FILE ? Lesson::KIND_FILE : Lesson::KIND_VIDEO;

                $validator->errors()->add($field, $this->serverLimitMessage($limitKind));

                return;
            }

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
     * Whether the server dropped this request's body before the application saw
     * it: nothing arrived, but the browser said how much it was sending.
     */
    private function emptiedByServer(): bool
    {
        $length = (int) $this->server('CONTENT_LENGTH', 0);

        if ($length <= 0) {
            return false;
        }

        if (ServerUploadLimits::exceedsPostMax($length)) {
            return true;
        }

        // Nothing at all arrived, not even the CSRF token the form always
        // carries, so the body was taken rather than left empty.
        return $this->all() === [];
    }

    /**
     * The sentence for a file the server refused for its size.
     */
    private function serverLimitMessage(string $kind): string
    {
        return __('trainer.lessons.errors.upload_over_server_limit', [
            'ceiling' => ServerUploadLimits::ceilingLabel() ?: __('trainer.lessons.errors.upload_ceiling_unknown'),
            'limit' => LessonLimits::megabytes(LessonLimits::maxKilobytesFor($kind)),
        ]);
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
