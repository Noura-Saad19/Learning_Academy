<?php

namespace App\Http\Requests\Admin;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Money the academy took at the desk, as the admin records it.
 *
 * The amount is required and is what actually came in: the form starts at the
 * course fee, and the admin can change it, because cash and instalments do not
 * always match the list price.
 */
class ManualPaymentRequest extends FormRequest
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
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => __('admin.payments.errors.amount'),
            'amount.min' => __('admin.payments.errors.amount'),
            'received_on.before_or_equal' => __('admin.payments.errors.received_on'),
        ];
    }
}
