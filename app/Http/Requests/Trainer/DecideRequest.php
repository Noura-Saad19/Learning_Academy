<?php

namespace App\Http\Requests\Trainer;

use App\Support\RejectionReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Approving or rejecting one request.
 *
 * The page number, the course filter and the search come back with the form so
 * the trainer lands where they were working; they are checked here too.
 */
class DecideRequest extends FormRequest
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
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            // The reason a rejection carries, from the picker beside the two
            // buttons. It is ignored on an approval, so it is only checked for
            // being one of the answers that picker offers.
            'rejection_reason' => ['sometimes', 'nullable', 'string', Rule::in(array_merge(RejectionReason::PRESETS, [RejectionReason::OTHER]))],
            'rejection_reason_other' => ['sometimes', 'nullable', 'string', 'max:'.RejectionReason::MAX_LENGTH],
            'request_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'course' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
