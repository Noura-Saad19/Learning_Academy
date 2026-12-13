<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * The student registration form.
 *
 * A new password is checked against the one policy the application declares in
 * AppServiceProvider::boot(), through Password::defaults(): the length, the
 * character classes, the breach check and the byte cap. No form writes those
 * rules out by hand, so this one cannot drift from the reset form or from the
 * profile forms. Signing in is deliberately left alone, so accounts made
 * before the policy can still log in with the password they already have.
 */
class RegisterRequest extends FormRequest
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
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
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
