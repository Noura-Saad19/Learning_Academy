<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * The academy's own identity: its name, and the marks and details that go with
 * it.
 *
 * The name used to be written into the code, in two languages and in several
 * places that disagreed with each other: "Etrain" in the language files,
 * "Learning Academy" hardcoded in the trainer pages and in four meta
 * descriptions, and a settings row whose name nothing read. Everything that
 * needs the name asks here now, and this asks the row the dashboard edits, so
 * there is one name and one place to change it.
 */
class Academy
{
    /**
     * Where the settings row is remembered for the length of one request.
     */
    private const SETTINGS = 'academy.settings';

    /**
     * The settings row, or an empty one when the site has never been set up.
     *
     * Read once per request: a page that writes twenty fees asks for the
     * currency twenty times, and a name the admin has just saved has to be on
     * the very next page, so the row is remembered on the request itself and
     * never for longer than that.
     */
    public static function settings(): Setting
    {
        $request = app('request');

        if ($request instanceof Request && $request->attributes->has(self::SETTINGS)) {
            return $request->attributes->get(self::SETTINGS);
        }

        $settings = Setting::first() ?: new Setting();

        if ($request instanceof Request) {
            $request->attributes->set(self::SETTINGS, $settings);
        }

        return $settings;
    }

    /**
     * The working hours as this page should print them.
     *
     * The hours are free text, so there is nothing to translate them from: the
     * academy writes the Arabic line itself and the pages pick the one for the
     * language they are rendering. A site that has not written the Arabic line
     * yet prints the English one rather than nothing.
     */
    public static function workingHours(): string
    {
        $settings = self::settings();
        $english = trim((string) $settings->work_hours);
        $arabic = trim((string) $settings->work_hours_ar);

        if (app()->getLocale() === 'ar' && $arabic !== '') {
            return $arabic;
        }

        return $english;
    }

    /**
     * The name the whole site carries: the browser tab, the header and footer,
     * the dashboard, the trainer pages and every message sent.
     *
     * APP_NAME is the fallback, for a site whose settings row has not been
     * filled in yet.
     */
    public static function name(): string
    {
        return self::firstFilled([self::settings()->name, config('app.name')]);
    }

    /**
     * The name a message leaves on: the academy's own name, with the sender
     * configured for mail as the fallback.
     */
    public static function mailFromName(): string
    {
        return self::firstFilled([self::settings()->name, config('mail.from.name'), config('app.name')]);
    }

    /**
     * The letters a square brand mark shows, taken from the name itself: one
     * for the dashboard, two for the trainer workspace.
     */
    public static function initials(int $letters = 2): string
    {
        $name = self::name();
        $initials = '';

        foreach (preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $initials .= mb_substr($word, 0, 1);

            if (mb_strlen($initials) >= $letters) {
                break;
            }
        }

        return mb_strtoupper($initials !== '' ? $initials : mb_substr($name, 0, $letters));
    }

    /**
     * The first value that is not blank, so an empty column falls through to
     * the next source instead of leaving a page with no name at all.
     *
     * @param  array<int, mixed>  $values
     */
    private static function firstFilled(array $values): string
    {
        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }
}
