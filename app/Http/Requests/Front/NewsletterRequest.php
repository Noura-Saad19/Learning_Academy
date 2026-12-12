<?php

namespace App\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The newsletter box in the footer.
 */
class NewsletterRequest extends FormRequest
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
            'email' => 'required|email|max:191',
        ];
    }
}
