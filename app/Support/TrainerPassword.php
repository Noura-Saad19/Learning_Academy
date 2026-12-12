<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class TrainerPassword
{
    public const HINT = 'Use at least 12 characters and no more than 72 bytes.';

    public static function rules(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', Password::min(12),
            function ($attribute, $value, $fail) {
                // bcrypt silently truncates after 72 bytes on older PHP versions.
                if (strlen($value) > 72 || strpos($value, "\0") !== false) {
                    $fail('Use no more than 72 bytes and no null characters.');
                }
            },
        ];
    }
}
