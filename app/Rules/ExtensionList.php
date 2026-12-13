<?php

namespace App\Rules;

use App\Support\LessonLimits;
use Illuminate\Contracts\Validation\Rule;

/**
 * The lesson file extensions the academy allows, as the settings page posts
 * them.
 *
 * The box takes a comma-separated list, because that is how a person writes a
 * list of extensions. Anything the site cannot store is refused with the list
 * of what it can, rather than being dropped silently: an admin who types "doc"
 * meaning Word 97 files should be told that .doc is stored, and an admin who
 * types something else entirely should be told what the choices are.
 */
class ExtensionList implements Rule
{
    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $known = LessonLimits::knownExtensions();
        $chosen = $this->chosen(is_string($value) ? $value : '');

        if ($chosen === []) {
            return false;
        }

        foreach ($chosen as $extension) {
            if (! in_array($extension, $known, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    public function chosen(string $value): array
    {
        $chosen = [];

        foreach (preg_split('/[\s,]+/', strtolower($value)) ?: [] as $extension) {
            $extension = ltrim(trim($extension), '.');

            if ($extension !== '' && ! in_array($extension, $chosen, true)) {
                $chosen[] = $extension;
            }
        }

        return $chosen;
    }

    public function message()
    {
        return __('admin.academy.lesson_extensions_invalid', [
            'known' => implode(', ', LessonLimits::knownExtensions()),
        ]);
    }
}
