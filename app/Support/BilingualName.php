<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * A course or a category is written in English, in Arabic, or in both.
 *
 * One name is enough, in either language. The plain name column is the one the
 * rest of the site reads, so when only the Arabic name is written the Arabic
 * name fills it and the record is named everywhere: a slug, a route, a sort and
 * every search keep working without knowing which language the name came in.
 * A record with neither name is refused, because there would be nothing to show.
 */
class BilingualName
{
    /**
     * The rules for the two name fields, in the one place the admin forms and
     * the trainer form read them so the three cannot drift apart.
     *
     * @return array<string, mixed>
     */
    public static function rules(int $max): array
    {
        return [
            // At least one of the two: this rule fails only when the Arabic
            // name is empty as well.
            'name' => ['nullable', 'string', 'max:'.$max, 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:'.$max],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name.required_without' => __('validation.one_name_required'),
        ];
    }

    /**
     * The pair to store: the plain name filled from the Arabic one when that is
     * all that was written, and an empty Arabic name kept as null.
     *
     * @return array{0: string, 1: string|null}
     *
     * @throws ValidationException when neither name was written
     */
    public static function settle($plain, $arabic): array
    {
        $plain = trim((string) $plain);
        $arabic = trim((string) $arabic);

        if ($plain === '' && $arabic !== '') {
            $plain = $arabic;
        }

        if ($plain === '') {
            throw ValidationException::withMessages(['name' => __('validation.one_name_required')]);
        }

        return [$plain, $arabic === '' ? null : $arabic];
    }
}
