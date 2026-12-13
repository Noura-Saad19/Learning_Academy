<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The reason an admin or a trainer gives when they reject an enrolment.
 *
 * One column holds it: course_student.rejection_reason. A reason picked from
 * the short list is stored as its key, so the student reads it in their own
 * language on their page and in the mail that tells them the decision; a
 * reason somebody typed is stored as the sentence they wrote. An approval
 * stores nothing, and a rejection nobody gave a reason for stores null rather
 * than a guess.
 */
class RejectionReason
{
    /**
     * The reasons the picker offers as one tap.
     */
    public const PRESETS = ['payment_window', 'incomplete_details', 'course_full'];

    /**
     * The choice that means "the list does not cover it, here is the reason".
     */
    public const OTHER = 'other';

    /**
     * course_student.rejection_reason is a VARCHAR(255).
     */
    public const MAX_LENGTH = 255;

    /**
     * What to save for what the picker sent back.
     *
     * @param  mixed  $choice  one of PRESETS, OTHER, or nothing chosen
     * @param  mixed  $text  the sentence typed beside OTHER
     */
    public static function fromInput($choice, $text): ?string
    {
        $choice = is_string($choice) ? trim($choice) : '';

        if (in_array($choice, self::PRESETS, true)) {
            return $choice;
        }

        if ($choice !== self::OTHER) {
            return null;
        }

        return self::normalise($text);
    }

    /**
     * A stored reason in the shape the column takes: a preset key, a typed
     * sentence cut to the column, or null when there is nothing to store.
     *
     * @param  mixed  $value
     */
    public static function normalise($value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (in_array($value, self::PRESETS, true)) {
            return $value;
        }

        // A text field can send any bytes at all; the column is utf8mb4, and a
        // sentence that is not valid UTF-8 is not a reason anybody wrote.
        if (! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);

        return Str::limit($value, self::MAX_LENGTH, '');
    }

    /**
     * What a reader sees: the preset in their language, or the typed sentence.
     */
    public static function label(?string $stored): ?string
    {
        // Each preset names its own key here rather than building one, so a
        // translation the code asks for is always visible in the source.
        switch ($stored) {
            case 'payment_window':
                return __('rejection.reasons.payment_window');
            case 'incomplete_details':
                return __('rejection.reasons.incomplete_details');
            case 'course_full':
                return __('rejection.reasons.course_full');
        }

        return $stored === '' ? null : $stored;
    }

    /**
     * The picker's choices, in the reader's language.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::PRESETS as $key) {
            $options[$key] = self::label($key);
        }

        return $options;
    }
}
