<?php

namespace App\Http\Requests\Trainer;

use App\Support\TrainerPassword;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new password for the signed-in trainer, with the strength the reset form
 * asks for, and only for someone who can prove they are already signed in.
 */
class ChangePasswordRequest extends FormRequest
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
            'current_password' => 'required|string|max:72',
            'password' => array_merge(TrainerPassword::rules(), ['different:current_password']),
        ];
    }
}
