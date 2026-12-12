<?php

namespace App\Support;

use Illuminate\Support\Str;

final class LocalTrainerDemo
{
    public const EMAIL = 'trainer@learningacademy.test';

    public static function enabled(): bool
    {
        return app()->environment('local');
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
