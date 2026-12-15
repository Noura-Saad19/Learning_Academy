<?php

namespace App\Support;

use Illuminate\Support\Str;

final class LocalTrainerDemo
{
    public const EMAIL = 'trainer@learningacademy.test';

    /**
     * The fixture is available on a laptop, and on a deployed demo when
     * DEMO_MODE is on: a visitor who can try the student and admin sides should
     * be able to try the trainer side too. Everywhere else it stays off, so a
     * real installation never carries this account.
     */
    public static function enabled(): bool
    {
        return config('demo.enabled') || app()->environment('local');
    }

    public static function isDemoEmail(string $email): bool
    {
        return Str::lower(trim($email)) === self::EMAIL;
    }

    public static function canSignIn(string $email): bool
    {
        return ! self::isDemoEmail($email) || self::enabled();
    }
}
