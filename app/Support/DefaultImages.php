<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\File;

/**
 * The picture to draw for a course or a trainer, and what to draw when there is
 * none.
 *
 * Three answers, in this order: the file the row names, if it is on disk; the
 * academy's default from the settings screen, if one was uploaded and is on
 * disk; the file the project ships. One place decides, so a row that names a
 * file somebody deleted falls back the same way as a row that names nothing -
 * which is the case that used to leave a card with no image area at all.
 *
 * The shipped files are SVGs drawn here rather than photographs of somebody
 * else's work, and they carry no text, so they need no translation and never
 * look like a missing asset.
 */
class DefaultImages
{
    /** The course card's shape: the size the theme's own course photos are. */
    public const COURSE_PLACEHOLDER = 'front/img/course-placeholder.svg';

    /** A trainer's photo in the card, which the theme draws at 50x50. */
    public const TRAINER_PLACEHOLDER = 'front/img/trainer-placeholder.svg';

    public static function course(?string $name): string
    {
        return self::resolve($name, 'uploads/Courses', 'default_course_image', self::COURSE_PLACEHOLDER);
    }

    public static function trainer(?string $name): string
    {
        return self::resolve($name, 'uploads/trainers', 'default_trainer_image', self::TRAINER_PLACEHOLDER);
    }

    /**
     * Whether the academy has uploaded a default of this kind.
     */
    public static function hasOwnDefault(string $field): bool
    {
        $name = trim((string) (self::settings()->{$field} ?? ''));

        return $name !== '' && File::exists(public_path('uploads/settings/'.$name));
    }

    private static function resolve(?string $name, string $directory, string $field, string $placeholder): string
    {
        $name = trim((string) $name);

        if ($name !== '' && File::exists(public_path($directory.'/'.$name))) {
            return asset($directory.'/'.$name);
        }

        $default = trim((string) (self::settings()->{$field} ?? ''));

        if ($default !== '' && File::exists(public_path('uploads/settings/'.$default))) {
            return asset('uploads/settings/'.$default);
        }

        return asset($placeholder);
    }

    private static function settings(): Setting
    {
        return Academy::settings();
    }
}
