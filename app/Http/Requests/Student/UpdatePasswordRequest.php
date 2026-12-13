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
    /**
     * The student area's own bag. One session holds every area's errors, and a
     * named bag is what keeps a trainer's failed sign-in from printing on a
     * student page.
     */
    protected $errorBag = 'student';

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
