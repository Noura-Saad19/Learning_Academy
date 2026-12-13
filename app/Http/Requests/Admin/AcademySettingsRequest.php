<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The academy's settings, as the dashboard form posts them.
 *
 * The two marks are held to what their bytes say they are, not to the name the
 * browser put on the file, and the payment rules are held to values that can
 * actually be used: a currency code the gateway accepts and windows a person
 * can wait out.
 */
class AcademySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'city', 'address', 'phone', 'work_hours', 'email', 'map', 'fb', 'twitter', 'insta'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => preg_replace('/^\s+|\s+$/u', '', $value)]);
            }
        }

        // A currency is written in capitals everywhere it is used, so it is
        // accepted in any case and stored in one.
        if (is_string($this->input('currency'))) {
            $this->merge(['currency' => Str::upper(trim($this->input('currency')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'work_hours' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'map' => ['nullable', 'string', 'max:2000'],
            'fb' => ['nullable', 'string', 'url', 'max:255'],
            'twitter' => ['nullable', 'string', 'url', 'max:255'],
            'insta' => ['nullable', 'string', 'url', 'max:255'],

            'logo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            // A favicon may be an .ico, which getimagesize() does not always
            // read, so it is held to its sniffed type instead of the image rule.
            'favicon' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/vnd.microsoft.icon,image/x-icon', 'max:512'],

            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'seat_hold_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'link_hours' => ['required', 'integer', 'min:1', 'max:8760'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.regex' => __('admin.academy.currency_invalid'),
            'seat_hold_hours.min' => __('admin.academy.seat_hold_invalid'),
            'link_hours.min' => __('admin.academy.link_hours_invalid'),
            'logo.image' => __('admin.academy.logo_invalid'),
            'logo.mimetypes' => __('admin.academy.logo_invalid'),
            'favicon.mimetypes' => __('admin.academy.favicon_invalid'),
        ];
    }
}
