<?php

namespace App\Http\Requests\Admin;

use App\Support\BilingualName;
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
        return BilingualName::rules(20);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return BilingualName::messages();
    }
}
