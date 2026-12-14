<?php

namespace App\Support;

/**
 * What the server itself will accept, which is not the same thing as what the
 * academy allows.
 *
 * Two settings on the machine stand between a trainer and a lesson upload:
 * `upload_max_filesize`, which caps one file, and `post_max_size`, which caps
 * the whole request. PHP applies them before the application sees anything, so
 * a limit saved on the settings page can be larger than the server will ever
 * let through, and a trainer would then be told their file is missing when in
 * fact it was refused for its size.
 *
 * This reads both from the running PHP. `lessons.server_ceiling_kb` can state
 * the ceiling instead, for a host where `ini_get` does not describe what the
 * web server in front of it actually accepts, and for a test that cannot change
 * a php.ini value at runtime.
 */
class ServerUploadLimits
{
    /**
     * The smaller of the two ceilings, in kilobytes, or 0 when the server
     * states no ceiling at all.
     */
    public static function ceilingKilobytes(): int
    {
        $stated = config('lessons.server_ceiling_kb');

        if ($stated !== null && $stated !== '') {
            return max(0, (int) $stated);
        }

        $ceilings = array_filter([
            self::uploadMaxKilobytes(),
            self::postMaxKilobytes(),
        ], fn ($kilobytes) => $kilobytes > 0);

        return $ceilings === [] ? 0 : (int) min($ceilings);
    }

    /**
     * The ceiling as a person reads it, or null when the server states none.
     */
    public static function ceilingLabel(): ?string
    {
        $kilobytes = self::ceilingKilobytes();

        return $kilobytes > 0 ? LessonLimits::humanSize($kilobytes * 1024) : null;
    }

    /**
     * `upload_max_filesize`: the largest single file PHP will accept.
     */
    public static function uploadMaxKilobytes(): int
    {
        return self::kilobytesFrom((string) ini_get('upload_max_filesize'));
    }

    /**
     * `post_max_size`: the largest request body PHP will accept.
     */
    public static function postMaxKilobytes(): int
    {
        return self::kilobytesFrom((string) ini_get('post_max_size'));
    }

    /**
     * Whether a request of this many bytes is larger than the server accepts.
     */
    public static function exceedsPostMax(int $bytes): bool
    {
        $postMax = self::postMaxKilobytes();

        return $postMax > 0 && $bytes > $postMax * 1024;
    }

    /**
     * An ini size as kilobytes. PHP writes them as "2M", "512K", "1G", a plain
     * number of bytes, or -1 for no limit at all.
     */
    public static function kilobytesFrom(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return 0;
        }

        $number = (float) $value;
        $unit = strtolower(substr($value, -1));

        if ($number <= 0) {
            return 0;
        }

        switch ($unit) {
            case 'g':
                return (int) round($number * 1024 * 1024);
            case 'm':
                return (int) round($number * 1024);
            case 'k':
                return (int) round($number);
            default:
                return (int) round($number / 1024);
        }
    }
}
