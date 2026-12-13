<?php

namespace App\Http\Requests\Admin;

use App\Models\RejectionReason;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A rejection reason in both languages.
 *
 * The admin writes the two, and a student reads the one that matches their
 * own language, so neither can be left empty.
 */
class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['text_en', 'text_ar'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => preg_replace('/^\s+|\s+$/u', '', $value)]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'text_en' => ['required', 'string', 'max:'.RejectionReason::MAX_LENGTH],
            'text_ar' => ['required', 'string', 'max:'.RejectionReason::MAX_LENGTH],
        ];
    }
}
