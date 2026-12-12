<?php

namespace App\Http\Requests\Student;

use App\Rules\NotABreachedPassword;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new password for the signed-in student, with the strength the registration
 * form asks for, and only for someone who can prove they are already signed in
 * to this account.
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
                'min:8',
                // Spelled out rather than left to the framework's Password
                // rule, whose messages are English whatever the page language
                // is. See validation.custom.password.regex.
                'regex:/\p{Ll}/u',
                'regex:/\p{Lu}/u',
                'regex:/\p{N}/u',
                'regex:/[\p{Z}\p{S}\p{P}]/u',
                // The same breach check the registration form makes, and the
                // last rule, so a password that fails a local rule never costs
                // a round trip to the service.
                new NotABreachedPassword(),
            ],
        ];
    }
}
