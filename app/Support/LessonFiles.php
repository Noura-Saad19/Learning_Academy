<?php

namespace App\Support;

use App\Models\Lesson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * The bytes behind a lesson: where an upload is written, what it is, and how it
 * is removed again.
 *
 * Three rules decide everything here.
 *
 * The disk is private. Lessons are written to storage/app/lessons, which is
 * outside public/, so no web server will hand a paid video to whoever guesses
 * its name. The only way to the bytes is the route in LessonFileController,
 * which checks the enrolment first.
 *
 * The content decides what the file is. The type is read out of the bytes by the
 * server, never taken from the name the browser sent: a request that renames a
 * PDF to "lesson.mp4" is still a PDF, and the extension the file is stored with
 * comes from that same reading. This is the difference between the client's
 * guess (getClientOriginalExtension) and the server's answer (getMimeType), and
 * only the second one is worth trusting.
 *
 * Every file is accounted for. A name is never reused, a replaced file is
 * deleted once the row has stopped pointing at it, and a deleted course takes
 * its directory with it, so nothing is left on the disk that no record can
 * reach.
 */
class LessonFiles
{
    /**
     * The office files that are zips with a manifest inside them. The server
     * reads all three as application/zip, so the archive is opened to find out
     * which one it is; the key is the part inside that only that format has.
     */
    private const OFFICE = [
        'word/document.xml' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xl/workbook.xml' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt/presentation.xml' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    /** The two readings a zip arrives under, depending on the server's libmagic. */
    private const ZIP_TYPES = ['application/zip', 'application/x-zip', 'application/x-zip-compressed'];

    public static function disk(): string
    {
        return (string) config('lessons.disk', 'lessons');
    }

    /**
     * The MIME types a kind of upload may be, ready for the `mimetypes` rule.
     */
    public static function mimeList(string $kind): string
    {
        return LessonLimits::mimeList($kind);
    }

    /**
     * The largest upload of this kind, in kilobytes. The limit is the academy's
     * and is read through LessonLimits, so the settings page decides it.
     */
    public static function maxKilobytes(string $kind): int
    {
        return $kind === Lesson::KIND_VIDEO
            ? LessonLimits::videoKilobytes()
            : LessonLimits::fileKilobytes();
    }

    /**
     * Write an upload for this lesson and answer the four columns that describe
     * it.
     *
     * @return array{content_path: string, content_name: string, content_mime: string, content_size: int}
     */
    public static function store(UploadedFile $file, Lesson $lesson, string $kind): array
    {
        [$mime, $extension] = self::sniff($file, $kind);

        // A random name, so two uploads can never land on one another, and a
        // directory per course, so a course's files can be removed in one step.
        $name = $lesson->id.'-'.Str::lower(Str::random(16)).'.'.$extension;
        $path = $file->storeAs('courses/'.$lesson->course_id, $name, self::disk());

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The lesson file could not be written.');
        }

        return [
            'content_path' => $path,
            'content_name' => self::downloadName($file, $lesson, $extension),
            'content_mime' => $mime,
            'content_size' => (int) $file->getSize(),
        ];
    }

    /**
     * What the server reads this upload to be, and the extension it is stored
     * with.
     *
     * @return array{0: string, 1: string}
     */
    public static function sniff(UploadedFile $file, string $kind): array
    {
        $mime = strtolower((string) $file->getMimeType());

        if ($kind === Lesson::KIND_FILE && in_array($mime, self::ZIP_TYPES, true)) {
            $mime = self::officeInside($file) ?? $mime;
        }

        $types = LessonLimits::uploadTypes($kind);

        if (! isset($types[$mime])) {
            throw new RuntimeException('This file is not one the site stores for a '.$kind.' lesson.');
        }

        return [$mime, $types[$mime]];
    }

    /**
     * Which Office format a zip really is, or null when it is an ordinary zip.
     *
     * Only the archive's index is read: nothing is extracted, so a zip bomb is
     * a zip that stays on the disk as a zip.
     */
    private static function officeInside(UploadedFile $file): ?string
    {
        $archive = new ZipArchive();

        if ($archive->open($file->getRealPath()) !== true) {
            return null;
        }

        try {
            if ($archive->locateName('[Content_Types].xml') === false) {
                return null;
            }

            foreach (self::OFFICE as $part => $mime) {
                if ($archive->locateName($part) !== false) {
                    return $mime;
                }
            }
        } finally {
            $archive->close();
        }

        return null;
    }

    /**
     * The name the student sees when they download the file.
     *
     * This is the only thing the client's file name is used for. It is cleaned
     * of anything that could end a header line or add a directory, because it
     * goes into Content-Disposition, and it falls back to the lesson's own name
     * when nothing usable is left.
     */
    private static function downloadName(UploadedFile $file, Lesson $lesson, string $extension): string
    {
        $name = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?]+/u', '', $name);
        $name = trim((string) $name);

        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'lesson-'.$lesson->id.'.'.$extension;
        }

        return Str::limit($name, 180, '');
    }

    /**
     * Whether a lesson's file is still on the disk. A row can name a file that
     * is not there, and the route answers "not found" rather than failing.
     */
    public static function exists(?string $path): bool
    {
        return (string) $path !== '' && Storage::disk(self::disk())->exists($path);
    }

    /**
     * The full path of a stored lesson file, for the response that streams it.
     */
    public static function path(string $path): string
    {
        return Storage::disk(self::disk())->path($path);
    }

    /**
     * Remove one stored file. A record can name a file that is already gone, so
     * a missing file is not an error.
     */
    public static function delete(?string $path): void
    {
        if ((string) $path !== '') {
            Storage::disk(self::disk())->delete($path);
        }
    }

    /**
     * Remove every file a course owns. Called when the course itself is deleted,
     * so the disk does not keep the lessons of a course nobody can reach.
     */
    public static function deleteCourse(int $courseId): void
    {
        Storage::disk(self::disk())->deleteDirectory('courses/'.$courseId);
    }
}
