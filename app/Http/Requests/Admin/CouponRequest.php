<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A coupon as the dashboard form posts it.
 *
 * The code is stored the way it will be typed: capitals, no spaces, and only
 * the characters a person can read back over a phone. A percentage has to
 * leave something to pay, so it stops below a hundred, and a sum is held to the
 * same ceiling a course fee has.
 */
class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Coupon::normalise($this->input('code'))]);
        }

        // An empty field means "not set", not an empty string: a coupon with no
        // use limit and one with a limit of nothing are different things.
        foreach (['course_id', 'max_uses', 'starts_at', 'expires_at'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && trim($value) === '') {
                $this->merge([$field => null]);
            }
        }

        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A code is one word a student types: letters, digits, a dash or an
            // underscore. Anything else is a typo waiting to happen.
            'code' => [
                'required',
                'string',
                'max:'.Coupon::CODE_MAX,
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                'unique:coupons,code',
            ],
            'type' => ['required', 'in:'.Coupon::TYPE_PERCENT.','.Coupon::TYPE_FIXED],
            'value' => ['required', 'integer', 'min:1'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * What the value may be depends on the type: a percentage may reach a
     * hundred, and a sum cannot be more than a course fee can be.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('value') || $validator->errors()->has('type')) {
                return;
            }

            $type = (string) $this->input('type');
            $value = (int) $this->input('value');

            // A hundred percent is allowed: the coupon settles the payment and
            // nothing is charged. More than a hundred is not a discount.
            if ($type === Coupon::TYPE_PERCENT && $value > Coupon::MAX_PERCENT) {
                $validator->errors()->add('value', __('admin.coupons.percent_limit', ['max' => Coupon::MAX_PERCENT]));
            }

            if ($type === Coupon::TYPE_FIXED && $value > Course::PRICE_MAX) {
                $validator->errors()->add('value', __('admin.coupons.fixed_limit', ['max' => number_format(Course::PRICE_MAX)]));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('admin.coupons.code_format'),
            'code.unique' => __('admin.coupons.code_taken'),
        ];
    }
}
