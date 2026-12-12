<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * How long a public form was on screen before it was sent back.
 *
 * The enrolment form is the one an anonymous script can post to as often as it
 * likes, so the page hands out a sealed timestamp when it is rendered and the
 * controller refuses anything that comes back too soon. A script that never
 * rendered the page has no token at all, which is refused the same way.
 *
 * The value is encrypted rather than signed with a plain hash so it cannot be
 * read or edited: a token from a real visit cannot be turned into a different
 * time, and one from another site cannot be forged without the application key.
 */
class FormFillTime
{
    /**
     * The name of the hidden field the form carries.
     */
    public const FIELD = 'form_token';

    /**
     * Nobody types a name, an address and a speciality in under three seconds.
     */
    public const MIN_SECONDS = 3;

    /**
     * A form left open this long has to be rendered again, so an old page
     * cannot be replayed forever.
     */
    public const MAX_MINUTES = 1440;

    /**
     * A token for the moment this page was rendered.
     */
    public static function issue(?Carbon $renderedAt = null): string
    {
        return Crypt::encryptString((string) ($renderedAt ?? now())->getTimestamp());
    }

    /**
     * What to make of the token that came back: 'ok', 'missing' (no token, or
     * one this application did not issue), 'too_fast' or 'stale'.
     */
    public static function verdict(?string $token): string
    {
        if ($token === null || $token === '') {
            return 'missing';
        }

        try {
            $renderedAt = (int) Crypt::decryptString($token);
        } catch (Throwable $e) {
            return 'missing';
        }

        if ($renderedAt <= 0) {
            return 'missing';
        }

        $age = now()->getTimestamp() - $renderedAt;

        if ($age < self::MIN_SECONDS) {
            return 'too_fast';
        }

        if ($age > self::MAX_MINUTES * 60) {
            return 'stale';
        }

        return 'ok';
    }
}
