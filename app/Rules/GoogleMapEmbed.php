<?php

namespace App\Rules;

use App\Support\MapEmbed;
use Illuminate\Contracts\Validation\Rule;

/**
 * The map field on the settings page: empty, or Google Maps' embed code.
 *
 * The contact page builds its iframe from the address in that code
 * (App\Support\MapEmbed), so a paste it cannot read is a map that would quietly
 * disappear. Refusing it here says why, while the person who pasted it is still
 * on the page.
 */
class GoogleMapEmbed implements Rule
{
    public function passes($attribute, $value): bool
    {
        return trim((string) $value) === '' || MapEmbed::source((string) $value) !== null;
    }

    public function message(): string
    {
        return __('admin.academy.map_invalid');
    }
}
