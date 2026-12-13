<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding one of the catalog's courses to a student by hand.
 */
class AssignCourseRequest extends FormRequest
{
    /**
     * The admin area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'admin';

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
        ];
    }
}
