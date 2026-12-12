<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The student's own name, address and speciality.
 *
 * The same rules the student met when they registered: a name and an address of
 * up to 191 characters, and an address nobody else holds.
 */
class UpdateProfileRequest extends FormRequest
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
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('students', 'email')->ignore($this->user('student')->getKey()),
            ],
            'speciality' => 'nullable|string|max:191',
        ];
    }
}
