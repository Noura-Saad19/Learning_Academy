<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Course and trainer photos, stored under public/uploads.
 *
 * The name used to be time().ext, so two photos uploaded in the same second
 * were written to the same file: the second one replaced the first and the
 * record saved a moment earlier pointed at someone else's picture. The name
 * now carries a random suffix, so no two uploads can collide.
 */
class PhotoUpload
{
    /**
     * Move an uploaded photo into public/uploads/<directory> and return the
     * name the record stores.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        // The extension is the client's, but the request rules have already
        // held it to jpg/jpeg/png, so nothing else can reach this point.
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');

        $name = date('YmdHis').'-'.Str::lower(Str::random(12)).'.'.$extension;

        $file->move(public_path('uploads/'.$directory), $name);

        return $name;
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
