<?php

namespace App\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The contact form on the public site.
 */
class ContactRequest extends FormRequest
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
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
            'subject' => 'nullable|string|max:191',
            'message' => 'required|string|max:10000',
        ];
    }
}
