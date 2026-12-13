<?php

namespace App\Http\Requests\Student;

use App\Rules\EgyptianMobile;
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
            // The number the academy can reach the student on, and the one the
            // payment asks Paymob for. Required: a student who cannot be
            // reached is a place that cannot be chased.
            'phone' => ['bail', 'required', 'string', 'max:20', new EgyptianMobile()],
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
