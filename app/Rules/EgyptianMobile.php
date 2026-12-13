<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

/**
 * An Egyptian mobile number.
 *
 * Written the way the country writes them: eleven digits starting 010, 011,
 * 012 or 015. The international forms (+20 10…, 0020 10…) are accepted and
 * stored in the local form, so one number has one shape in the table and the
 * gateway is handed something it takes.
 */
class EgyptianMobile implements Rule
{
    /**
     * The local form every number is stored in.
     */
    public const PATTERN = '/^01[0125][0-9]{8}$/';

    /**
     * The number in its local form, or null when it is not one.
     *
     * @param  mixed  $value
     */
    public static function normalise($value): ?string
    {
        // Spaces, dashes and brackets are how people write a number down; they
        // are not part of it.
        $digits = preg_replace('/[\s\-()]/', '', (string) $value);

        if (strpos($digits, '+20') === 0) {
            $digits = '0'.substr($digits, 3);
        } elseif (strpos($digits, '0020') === 0) {
            $digits = '0'.substr($digits, 4);
        } elseif (strpos($digits, '20') === 0 && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return preg_match(self::PATTERN, $digits) === 1 ? $digits : null;
    }

    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return self::normalise($value) !== null;
    }

    /**
     * @return string
     */
    public function message()
    {
        return __('validation.egyptian_mobile');
    }
}
