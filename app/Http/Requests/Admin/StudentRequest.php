<?php

namespace App\Http\Requests\Admin;

use App\Rules\EgyptianMobile;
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
            // Optional here: an account made before the column existed is
            // filled in from the student's page, and a blank field leaves the
            // number it already has.
            'phone' => ['nullable', 'string', 'max:20', new EgyptianMobile()],
            // The student's photo, held to the same types as a trainer's.
            'img' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png'],
            // Ticking the remove box is a request in its own right, and a new
            // upload beside it still wins.
            'remove_img' => ['nullable', 'boolean'],
        ];
    }
}
