<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The message a trainer writes to everyone on a course.
 *
 * The subject and the words are both required: a message with no subject is
 * the one a student deletes unread, and one with no words says nothing.
 */
class AnnounceCourseRequest extends FormRequest
{
    /**
     * The trainer area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'trainer';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }
}
