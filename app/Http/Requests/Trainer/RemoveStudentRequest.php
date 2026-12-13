<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Taking one student off a roster.
 *
 * The page number and the search come back with the form so the trainer lands
 * on the list they were working through, not the first page of it.
 */
class RemoveStudentRequest extends FormRequest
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
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
