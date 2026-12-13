<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The signed-in admin's own name and address. The address has to stay unique,
 * and keeping the one the account already has is not a clash with itself.
 */
class UpdateProfileRequest extends FormRequest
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
            'username' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('admins', 'email')->ignore($this->user('admin')->getKey()),
            ],
        ];
    }
}
