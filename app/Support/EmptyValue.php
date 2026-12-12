<?php

namespace App\Support;

/**
 * How a missing value is printed: one em dash, in both languages.
 *
 * A dash says "nothing here" without a word to translate, and it keeps the
 * cell aligned with the rows above and below it. It replaces the wording the
 * screens used to carry ("not exist", "Not recorded", "Unknown"), which read
 * like a status of their own rather than the absence of one.
 */
class EmptyValue
{
    public const DASH = '—';

    /**
     * The value itself, or the dash when there is nothing to show.
     *
     * @param  mixed  $value
     */
    public static function of($value): string
    {
        if ($value === null) {
            return self::DASH;
        }

        if (is_string($value) && trim($value) === '') {
            return self::DASH;
        }

        return (string) $value;
    }
}
