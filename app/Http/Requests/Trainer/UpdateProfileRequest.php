<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The trainer's own profile.
 *
 * The form edits the name, the phone number, the speciality and the photo, and
 * nothing else: the fields that would let a trainer reach another account or
 * change the address they sign in with are refused rather than ignored.
 */
class UpdateProfileRequest extends FormRequest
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
            'id' => 'prohibited',
            'trainer_id' => 'prohibited',
            'email' => 'prohibited',
            'password' => 'prohibited',
            'remember_token' => 'prohibited',
            'name' => 'required|string|max:50',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/\A[0-9+(). \-]+\z/'],
            'speciality' => 'required|string|max:50',
            'photo' => 'nullable|file|image|mimes:jpeg,png|max:2048|dimensions:max_width=2048,max_height=2048',
        ];
    }
}
