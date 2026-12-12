<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The student sign-in form.
 *
 * Only the shape of the fields is checked here. Whether the password is right,
 * whether the address has been proven and how many times it may be wrong is the
 * controller's business.
 */
class LoginRequest extends FormRequest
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
            'email' => 'required|email|max:191',
            'password' => 'required|string',
        ];
    }
}
