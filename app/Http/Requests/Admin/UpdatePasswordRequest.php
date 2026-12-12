<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A new password for the signed-in admin, with the strength the student
 * accounts use.
 *
 * The shape of the password is checked here; that the current password is
 * right is checked against the stored hash in the controller.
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
            ],
        ];
    }
}
