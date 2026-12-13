<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The trainer sign-in form.
 *
 * Only the shape of the fields is checked here. Whether the password is right,
 * and how many times it may be wrong, is the controller's business.
 */
class LoginRequest extends FormRequest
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
            'email' => 'required|string|email|max:191',
            'password' => 'required|string|max:72',
        ];
    }
}
