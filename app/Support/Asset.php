<?php

namespace App\Support;

/**
 * A stylesheet or a script, with the file's own modification time on it.
 *
 * A page asks for the same address every time - `css/style.css` - so a browser
 * that has it keeps it until its own cache expires, whatever was deployed in
 * between. That is how a fixed layout reaches some visitors and not others.
 *
 * The answer here is the address plus `?v=<mtime>`: the address changes when the
 * file changes and only then, so a returning visitor gets the new sheet and a
 * visitor who already has the current one gets a 304 rather than a download.
 *
 * Everything this returns is still built by Laravel's own asset(), so ASSET_URL,
 * the scheme and the host all behave exactly as they did before.
 */
class Asset
{
    /**
     * What this request has already worked out, so a sheet named in two places
     * costs one stat rather than two.
     *
     * @var array<string, string>
     */
    private static array $resolved = [];

    /**
     * The address of a file under public/, versioned by its modification time.
     *
     * A path with no file behind it (a sheet a deployment has not copied yet)
     * is returned unversioned rather than breaking the page: a missing file is
     * a 404 either way, and the address still says where it should have been.
     */
    public static function url(string $path): string
    {
        if (isset(self::$resolved[$path])) {
            return self::$resolved[$path];
        }

        $url = asset($path);
        $file = public_path($path);

        if (is_file($file)) {
            // PHP remembers the answer per path for the life of the request; a
            // file rewritten inside one (the suite does) would answer with the
            // stamp it had before.
            clearstatcache(true, $file);
            $stamp = filemtime($file);
            if ($stamp !== false) {
                $url .= (str_contains($url, '?') ? '&' : '?').'v='.$stamp;
            }
        }

        return self::$resolved[$path] = $url;
    }

    /**
     * Forget what was worked out. The suite writes and touches files, and a
     * static cache that outlives the request would answer for the old file.
     */
    public static function forget(): void
    {
        self::$resolved = [];
    }
}
