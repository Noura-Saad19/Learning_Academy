<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The student form, which the create and the edit page both post to.
 *
 * An address belongs to one student, so the edit form's rule ignores the record
 * it is editing.
 */
class StudentRequest extends FormRequest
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
            'name' => 'nullable|string|max:50',
            'email' => $this->routeIs('admin.students.update')
                ? ['required', 'string', 'email', 'max:50', Rule::unique('students')->ignore($this->id)]
                : 'required|string|email|max:50|unique:students',
            'speciality' => 'nullable|string|max:20',
        ];
    }
}
