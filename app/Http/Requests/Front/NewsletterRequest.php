<?php

namespace App\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The newsletter box in the footer.
 */
class NewsletterRequest extends FormRequest
{
    /**
     * The front area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'front';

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
