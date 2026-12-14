<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The message the academy writes to a reader.
 *
 * The same two rules the trainer's form uses: a subject and words. The third
 * question is who it is for, and each answer carries its own id, so the address
 * is never typed by hand.
 */
class SendMailRequest extends FormRequest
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
        return [
            'audience' => ['required', Rule::in(['student', 'course', 'trainer'])],
            'student_id' => ['required_if:audience,student', 'nullable', 'integer', 'exists:students,id'],
            'course_id' => ['required_if:audience,course', 'nullable', 'integer', 'exists:courses,id'],
            'trainer_id' => ['required_if:audience,trainer', 'nullable', 'integer', 'exists:trainers,id'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required_if' => __('admin.mail.errors.no_student'),
            'course_id.required_if' => __('admin.mail.errors.no_course'),
            'trainer_id.required_if' => __('admin.mail.errors.no_trainer'),
        ];
    }
}
