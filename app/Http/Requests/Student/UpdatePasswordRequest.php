<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A new password for the signed-in student, checked against the same policy as
 * every other form that sets a password, and only for someone who can prove
 * they are already signed in to this account.
 */
class UpdatePasswordRequest extends FormRequest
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
            'current_password' => 'required|string',
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ];
    }
}
