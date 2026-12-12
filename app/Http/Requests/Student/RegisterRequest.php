<?php

namespace App\Http\Requests\Student;

use App\Rules\NotABreachedPassword;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The student registration form.
 *
 * A new password has to hold up to guessing: at least eight characters with an
 * upper and a lower case letter, a number and a symbol, and it must not be one
 * that has already turned up in a data breach. Signing in is deliberately left
 * alone, so accounts that were made before these rules can still log in with
 * the password they already have.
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
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                'min:8',
                // The four shape rules, spelled out instead of left to the
                // framework's Password rule: that rule writes its own messages
                // in English, whatever language the page is in. The sentence a
                // visitor sees comes from validation.custom.password.regex.
                'regex:/\p{Ll}/u',
                'regex:/\p{Lu}/u',
                'regex:/\p{N}/u',
                'regex:/[\p{Z}\p{S}\p{P}]/u',
                // Last, so a password that fails a local rule never costs a
                // round trip to the breach service.
                new NotABreachedPassword(),
            ],
        ];
    }
}
