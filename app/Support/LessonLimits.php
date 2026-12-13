<?php

namespace App\Support;

use App\Models\Lesson;

/**
 * The limits a lesson upload is held to: how large a video may be, how large a
 * file may be, and which kinds of file are accepted.
 *
 * They belong to the academy, not to the machine, so they live in the settings
 * row the dashboard edits, beside the payment windows. A site that has never
 * saved them falls back to config/lessons.php, which is what a fresh clone
 * runs on. Everything that needs a limit reads it here and nowhere else: the
 * form request that validates an upload, the hint beside the field, the message
 * a trainer reads when a file is refused, and the storage step that decides the
 * extension a file is written under. One reader means raising a limit on the
 * settings page changes what the site accepts, with no file edited.
 */
class LessonLimits
{
    /**
     * What a site that has saved no setting and set no environment variable
     * runs on. Small on purpose: a shared host is not a video platform, and a
     * limit nobody can reach is a limit that never protects anything.
     */
    public const DEFAULT_VIDEO_MB = 64;
    public const DEFAULT_FILE_MB = 16;

    /**
     * The largest either limit may be set to, in megabytes. Above this the
     * upload is a matter for the machine's own php.ini, not for this page.
     */
    public const MAX_MB = 2048;

    public static function videoMegabytes(): int
    {
        return max(1, (int) floor(self::videoKilobytes() / 1024));
    }

    public static function fileMegabytes(): int
    {
        return max(1, (int) floor(self::fileKilobytes() / 1024));
    }

    public static function videoKilobytes(): int
    {
        return self::kilobytesFrom(Academy::settings()->lesson_video_max_mb, Lesson::KIND_VIDEO, self::DEFAULT_VIDEO_MB);
    }

    public static function fileKilobytes(): int
    {
        return self::kilobytesFrom(Academy::settings()->lesson_file_max_mb, Lesson::KIND_FILE, self::DEFAULT_FILE_MB);
    }

    /**
     * The limit for one kind of upload, in kilobytes, which is the unit
     * Laravel's own size rule counts in.
     */
    public static function maxKilobytesFor(string $kind): int
    {
        return $kind === Lesson::KIND_VIDEO ? self::videoKilobytes() : self::fileKilobytes();
    }

    /**
     * The extensions a lesson file may be stored as, in the order the settings
     * page lists them.
     *
     * @return array<int, string>
     */
    public static function fileExtensions(): array
    {
        $stored = trim((string) Academy::settings()->lesson_file_extensions);
        $known = self::knownExtensions();

        if ($stored === '') {
            return $known;
        }

        $chosen = [];

        foreach (preg_split('/[\s,]+/', strtolower($stored)) ?: [] as $extension) {
            $extension = ltrim(trim($extension), '.');

            if ($extension !== '' && in_array($extension, $known, true) && ! in_array($extension, $chosen, true)) {
                $chosen[] = $extension;
            }
        }

        // A stored list that names nothing the site knows is treated as unset
        // rather than as "nothing may be uploaded", which would look like a
        // broken form to whoever saved it.
        return $chosen === [] ? $known : $chosen;
    }

    /**
     * Every extension the site knows how to store, whatever is selected.
     *
     * @return array<int, string>
     */
    public static function knownExtensions(): array
    {
        return array_values(array_unique(array_values((array) config('lessons.types.file', []))));
    }

    /**
     * The extension list as a sentence reads it: "pdf, docx, xlsx".
     */
    public static function extensionList(string $kind = Lesson::KIND_FILE): string
    {
        return implode(', ', self::extensionsFor($kind));
    }

    /**
     * @return array<int, string>
     */
    public static function extensionsFor(string $kind): array
    {
        return $kind === Lesson::KIND_FILE ? self::fileExtensions() : array_values((array) config('lessons.types.video', []));
    }

    /**
     * The types an upload of this kind may be, as the map the sniffer reads:
     * MIME type => the extension it is stored with.
     *
     * A file's type is read from its bytes, so the selected extensions are the
     * answer to "what may this be", and the map turns that back into the types
     * the server will report.
     *
     * @return array<string, string>
     */
    public static function uploadTypes(string $kind): array
    {
        $types = (array) config('lessons.types.'.$kind, []);

        if ($kind !== Lesson::KIND_FILE) {
            return $types;
        }

        $allowed = self::fileExtensions();

        return array_filter($types, fn ($extension) => in_array($extension, $allowed, true));
    }

    /**
     * The same list, ready for a `mimetypes` rule.
     */
    public static function mimeList(string $kind): string
    {
        return implode(',', array_keys(self::uploadTypes($kind)));
    }

    /**
     * Kilobytes as a person reads them: "64 MB".
     */
    public static function megabytes(int $kilobytes): string
    {
        return self::humanSize($kilobytes * 1024);
    }

    /**
     * A byte count as a person reads it: "512 KB", "1.5 MB", "64 MB".
     */
    public static function humanSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024).' KB';
        }

        $megabytes = $bytes / (1024 * 1024);

        return (floor($megabytes) === $megabytes ? (int) $megabytes : round($megabytes, 1)).' MB';
    }

    /**
     * The saved value in megabytes, the configured value in kilobytes when
     * nothing is saved, and the default when neither is set.
     *
     * @param  mixed  $value
     */
    private static function kilobytesFrom($value, string $kind, int $defaultMb): int
    {
        if ($value === null || $value === '') {
            return max(1, (int) config('lessons.max.'.$kind, $defaultMb * 1024));
        }

        return max(1, (int) $value) * 1024;
    }
}
