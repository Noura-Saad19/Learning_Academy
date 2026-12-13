<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A new password for the signed-in trainer, checked against the one policy in
 * AppServiceProvider::boot(), and only for someone who can prove they are
 * already signed in.
 *
 * The 72-byte cap this form has always had is part of that policy now, so it
 * guards every password on the site, not just this one.
 */
class ChangePasswordRequest extends FormRequest
{
    /**
     * The trainer area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'trainer';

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
            'current_password' => 'required|string|max:72',
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::defaults(),
                'different:current_password',
            ],
        ];
    }
}
