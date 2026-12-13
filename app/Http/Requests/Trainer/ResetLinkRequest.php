<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The address a password link was sent to, which the link itself carries.
 */
class ResetLinkRequest extends FormRequest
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
        ];
    }
}
