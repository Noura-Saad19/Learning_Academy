<?php

namespace App\Http\Requests\Admin;

use App\Rules\ExtensionList;
use App\Support\LessonLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The academy's settings, as the dashboard form posts them.
 *
 * The two marks are held to what their bytes say they are, not to the name the
 * browser put on the file; the payment rules are held to values that can
 * actually be used: a currency code the gateway accepts and windows a person
 * can wait out; and the lesson limits are held to sizes a host can hold and to
 * the file types the site actually knows how to store.
 */
class AcademySettingsRequest extends FormRequest
{
    /**
     * The blocks the page is written in, and the fields each one owns.
     *
     * Every block is its own form with its own save button, so a save carries
     * one section and the rules of that section alone: a missing name in the
     * identity block cannot stop the marks block from saving, and a block that
     * does not contain the logo cannot blank it.
     *
     * @var array<string, array<int, string>>
     */
    public const SECTIONS = [
        'identity' => ['name', 'email', 'phone', 'work_hours', 'work_hours_ar', 'city', 'address', 'map'],
        'social' => ['fb', 'twitter', 'insta'],
        'payments' => ['currency', 'seat_hold_hours', 'link_hours', 'expiry_cap'],
        'tax' => ['tax_number', 'tax_rate'],
        'lessons' => ['lesson_video_max_mb', 'lesson_file_max_mb', 'lesson_file_extensions'],
        'winback' => ['winback_days'],
        'legal' => ['privacy_policy', 'privacy_policy_ar', 'terms', 'terms_ar'],
        'marks' => [
            'logo', 'remove_logo',
            'favicon', 'remove_favicon',
            'default_course_image', 'remove_default_course_image',
            'default_trainer_image', 'remove_default_trainer_image',
        ],
    ];

    /**
     * The section this request is saving, or null when it carries the whole
     * page at once (which is what the older single form posted, and what the
     * tests that cover the whole page still post).
     */
    public function section(): ?string
    {
        $section = (string) $this->input('section', '');

        return array_key_exists($section, self::SECTIONS) ? $section : null;
    }

    /**
     * The fields this request may write.
     *
     * @return array<int, string>
     */
    public function fields(): array
    {
        $section = $this->section();

        if ($section !== null) {
            return self::SECTIONS[$section];
        }

        return array_merge(...array_values(self::SECTIONS));
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'city', 'address', 'phone', 'work_hours', 'work_hours_ar', 'email', 'map', 'fb', 'twitter', 'insta', 'tax_number', 'privacy_policy', 'privacy_policy_ar', 'terms', 'terms_ar'] as $field) {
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

        // Extensions are stored lower case and without the dot, in one
        // comma-separated list, whichever way they were typed: "PDF, .Docx"
        // and "pdf,docx" are the same list. What is not a type the site knows
        // is left for the rule to refuse, so the admin is told rather than
        // quietly losing a choice they made.
        if (is_string($this->input('lesson_file_extensions'))) {
            $extensions = [];

            foreach (preg_split('/[\s,]+/', strtolower((string) $this->input('lesson_file_extensions'))) ?: [] as $extension) {
                $extension = ltrim(trim($extension), '.');

                if ($extension !== '' && ! in_array($extension, $extensions, true)) {
                    $extensions[] = $extension;
                }
            }

            $this->merge(['lesson_file_extensions' => implode(', ', $extensions)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->allRules();

        $section = $this->section();

        if ($section === null) {
            return $rules;
        }

        $fields = self::SECTIONS[$section];

        return array_filter(
            $rules,
            fn ($key) => in_array($key, $fields, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function allRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            // The two pages the footer links to. Long on purpose: the academy
            // writes them itself, and a paragraph is not a tweet.
            'privacy_policy' => ['nullable', 'string', 'max:20000'],
            'privacy_policy_ar' => ['nullable', 'string', 'max:20000'],
            'terms' => ['nullable', 'string', 'max:20000'],
            'terms_ar' => ['nullable', 'string', 'max:20000'],
            'work_hours' => ['required', 'string', 'max:100'],
            // Optional: a site that has not written its Arabic hours prints the
            // English line on the Arabic pages instead of an empty gap.
            'work_hours_ar' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:191'],
            // Google Maps' embed code. The address is read out of it and the
            // iframe rebuilt from that address, so a paste that carries anything
            // else is refused rather than printed.
            'map' => ['nullable', 'string', 'max:2000', new \App\Rules\GoogleMapEmbed()],
            'fb' => ['nullable', 'string', 'url', 'max:255'],
            'twitter' => ['nullable', 'string', 'url', 'max:255'],
            'insta' => ['nullable', 'string', 'url', 'max:255'],

            'logo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            // A favicon may be an .ico, which getimagesize() does not always
            // read, so it is held to its sniffed type instead of the image rule.
            'favicon' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/vnd.microsoft.icon,image/x-icon', 'max:512'],
            'remove_favicon' => ['nullable', 'boolean'],
            // The pictures the cards show when a course or a trainer has none.
            // Same rules as the logo: a sniffed JPEG or PNG, two megabytes.
            'default_course_image' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            'remove_default_course_image' => ['nullable', 'boolean'],
            'default_trainer_image' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            'remove_default_trainer_image' => ['nullable', 'boolean'],

            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],

            // The tax registration number and the rate it is charged at. Both
            // optional, and the invoice's tax line stays off until both are
            // filled in: a rate with no number on the paper is not an invoice
            // any tax office would accept.
            'tax_number' => ['nullable', 'string', 'max:60'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            // Days of silence before the academy writes to a student who stopped
            // opening lessons. 0 turns the nudge off.
            'winback_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'seat_hold_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'link_hours' => ['required', 'integer', 'min:1', 'max:8760'],
            // How many times one student may lose a place on one course to an
            // expired link before the site stops offering another.
            'expiry_cap' => ['nullable', 'integer', 'min:0', 'max:100'],

            'lesson_video_max_mb' => ['required', 'integer', 'min:1', 'max:'.LessonLimits::MAX_MB],
            'lesson_file_max_mb' => ['required', 'integer', 'min:1', 'max:'.LessonLimits::MAX_MB],
            'lesson_file_extensions' => ['required', 'string', 'max:255', new ExtensionList()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.regex' => __('admin.academy.currency_invalid'),
            'tax_rate.numeric' => __('admin.academy.tax_rate_invalid'),
            'tax_rate.max' => __('admin.academy.tax_rate_invalid'),
            'seat_hold_hours.min' => __('admin.academy.seat_hold_invalid'),
            'link_hours.min' => __('admin.academy.link_hours_invalid'),
            'expiry_cap.min' => __('admin.academy.expiry_cap_invalid'),
            'expiry_cap.max' => __('admin.academy.expiry_cap_invalid'),
            'logo.image' => __('admin.academy.logo_invalid'),
            'logo.mimetypes' => __('admin.academy.logo_invalid'),
            'default_course_image.image' => __('admin.academy.default_image_invalid'),
            'default_course_image.mimetypes' => __('admin.academy.default_image_invalid'),
            'default_trainer_image.image' => __('admin.academy.default_image_invalid'),
            'default_trainer_image.mimetypes' => __('admin.academy.default_image_invalid'),
            'favicon.mimetypes' => __('admin.academy.favicon_invalid'),
            'lesson_video_max_mb.min' => __('admin.academy.lesson_size_invalid'),
            'lesson_video_max_mb.max' => __('admin.academy.lesson_size_invalid'),
            'lesson_file_max_mb.min' => __('admin.academy.lesson_size_invalid'),
            'lesson_file_max_mb.max' => __('admin.academy.lesson_size_invalid'),
            'lesson_file_extensions.required' => __('admin.academy.lesson_extensions_invalid', [
                'known' => implode(', ', LessonLimits::knownExtensions()),
            ]),
        ];
    }
}
