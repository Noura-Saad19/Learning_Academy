<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A new password for the signed-in admin, checked against the one policy in
 * AppServiceProvider::boot(), which now includes the breach check the admin
 * form used to go without.
 *
 * The shape of the password is checked here; that the current password is
 * right is checked against the stored hash in the controller.
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * The admin area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'admin';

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
