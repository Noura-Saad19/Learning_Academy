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
            // The content decides what the file is and what it is stored as:
            // the MIME type is read from the bytes, never from the name the
            // browser sent, and PhotoUpload names the file from that same
            // reading.
            'img' => ($this->routeIs('admin.trainers.update') ? 'nullable' : 'required').'|image|mimetypes:image/jpeg,image/png',
            // Ticking the remove box is a request in its own right, and a
            // new upload beside it still wins.
            'remove_img' => ['nullable', 'boolean'],
            // The capability checkbox. Its hidden field makes an unticked box
            // arrive as 0, so the value is always one of the two answers.
            'can_remove_students' => 'nullable|boolean',
        ];
    }
}
