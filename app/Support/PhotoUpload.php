<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The images the dashboard uploads: course and trainer photos, and the
 * academy's logo and favicon, stored under public/uploads.
 *
 * The name used to be time().ext, so two photos uploaded in the same second
 * were written to the same file: the second one replaced the first and the
 * record saved a moment earlier pointed at someone else's picture. The name
 * now carries a random suffix, so no two uploads can collide.
 *
 * The extension is the one the server read out of the bytes, never the one the
 * browser put in the file name. A file name is a string the visitor writes, and
 * everything under public/uploads is served by the web server: the upload rules
 * refuse php, php3, php4, php5, phtml and phar by name and nothing else, so a
 * name ending .pht or .php7 got through them and was written to disk as it
 * came, for the web server to hand to PHP instead of to the browser.
 */
class PhotoUpload
{
    /**
     * The extension each kind of photo is written with, keyed by what its bytes
     * say it is. A photo the list does not know is refused rather than stored
     * under a name nobody chose.
     */
    private const EXTENSIONS = [
        'jpg' => 'jpg',
        'jpeg' => 'jpg',
        'png' => 'png',
        // A favicon is the one image that may be an icon file; the request
        // rules hold it to a sniffed image type before it gets this far.
        'ico' => 'ico',
    ];

    /**
     * Move an uploaded photo into public/uploads/<directory> and return the
     * name the record stores.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $name = date('YmdHis').'-'.Str::lower(Str::random(12)).'.'.self::extensionOf($file);

        $file->move(public_path('uploads/'.$directory), $name);

        return $name;
    }

    /**
     * The extension this upload is written with, taken from its content.
     *
     * The request rules have already held the file to a JPEG or a PNG, so this
     * reads the same bytes they did; it exists so the name on disk can never be
     * decided by the name the browser sent.
     */
    public static function extensionOf(UploadedFile $file): string
    {
        $detected = strtolower((string) $file->extension());

        if (! isset(self::EXTENSIONS[$detected])) {
            throw new RuntimeException('This file is not a photo the site can store.');
        }

        return self::EXTENSIONS[$detected];
    }

    /**
     * Remove a photo from the upload directory. A record can carry the name of
     * a file that is not there, so a missing file is not an error.
     */
    public static function delete(?string $name, string $directory): void
    {
        if ($name === null || $name === '') {
            return;
        }

        $path = public_path('uploads/'.$directory.'/'.$name);

        if (File::exists($path)) {
            File::delete($path);
        }
    }
}
