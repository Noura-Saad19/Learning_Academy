<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The trainer form, which the create and the edit page both post to.
 *
 * A new trainer has to bring a photo. The edit form keeps the photo the record
 * already has when the field is left empty.
 */
class TrainerRequest extends FormRequest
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
            'name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'speciality' => 'required|string|max:50',
            'img' => ($this->routeIs('admin.trainers.update') ? 'nullable' : 'required').'|image|mimes:jpg,jpeg,png',
        ];
    }
}
