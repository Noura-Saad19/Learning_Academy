<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The student's own photo, on the profile page.
 *
 * Held to what the bytes say the file is, never the name the browser sent, and
 * to the same two types a trainer's photo is held to. The remove box is a
 * request in its own right, and a new upload beside it still wins.
 */
class UpdatePhotoRequest extends FormRequest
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
            'img' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png'],
            'remove_img' => ['nullable', 'boolean'],
        ];
    }
}
