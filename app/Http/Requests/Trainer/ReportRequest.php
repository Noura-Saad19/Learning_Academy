<?php

namespace App\Http\Requests\Trainer;

use App\Models\RejectionReason;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reporting a pending request to an administrator.
 *
 * The page number, the course filter and the search come back with the form so
 * the trainer lands where they were working; they are checked here too.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('report_note');
        if (is_string($note)) {
            $this->merge(['report_note' => preg_replace('/^\s+|\s+$/u', '', $note)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:18'],
            'rejection_reason_other' => ['sometimes', 'nullable', 'string', 'max:'.RejectionReason::MAX_LENGTH],
            'report_target' => ['sometimes', 'integer', 'min:1'],
            'report_note' => ['required', 'string', 'max:500'],
            'request_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'course' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
