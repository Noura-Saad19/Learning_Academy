<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding one of the catalog's courses to a student by hand.
 */
class AssignCourseRequest extends FormRequest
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
            'course_id' => 'required|exists:courses,id',
            // The answer to the box that asks before a rejection is reversed.
            // Absent means the admin was not asked, so nothing is reversed.
            'confirm_approve' => ['nullable', 'boolean'],
        ];
    }
}
