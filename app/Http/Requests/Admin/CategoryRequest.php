<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The category form, which the create and the edit page both post to.
 *
 * One class for the two, so the rules cannot drift apart.
 */
class CategoryRequest extends FormRequest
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
            'name' => 'required|string|max:20',
            // Optional: an empty Arabic name means the category is called the
            // same thing in both languages.
            'name_ar' => 'nullable|string|max:20',
        ];
    }
}
