<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The page number of one course's roster. A page past the end is not an error
 * and is handled by the controller; a page that is not a number at all is.
 */
class CoursePageRequest extends FormRequest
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
            'page' => 'sometimes|integer|min:1|max:1000000',
        ];
    }
}
