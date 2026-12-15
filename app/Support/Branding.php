<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\File;

/**
 * The academy's mark, wherever the application draws it.
 *
 * Two questions, answered in one place so the tab, the header and the dashboard
 * cannot disagree:
 *
 * - the icon a browser puts on the tab: the uploaded favicon, else the uploaded
 *   logo, else the favicon the project ships. The favicon column ships holding
 *   the theme's own file, so "has an uploaded favicon" is a question about the
 *   file, not about the column being filled;
 * - the logo the site draws: the uploaded logo, or nothing, in which case the
 *   header keeps the lettered badge it has always drawn.
 */
class Branding
{
    /** The icon the project ships, used until something better is uploaded. */
    public const SHIPPED_ICON = 'uploads/settings/favicon.png';

    /**
     * The tab icon, in the order the academy's own marks should win.
     */
    public static function iconUrl(): string
    {
        $settings = Academy::settings();

        $favicon = trim((string) $settings->favicon);

        if ($favicon !== '' && File::exists(public_path('uploads/settings/'.$favicon))) {
            return asset('uploads/settings/'.$favicon);
        }

        $logo = self::logoUrl();

        if ($logo !== null) {
            return $logo;
        }

        return asset(self::SHIPPED_ICON);
    }

    /**
     * The uploaded logo, or null when the academy has not uploaded one. The
     * file the project ships is the theme's wordmark, not the academy's, so it
     * is never handed back here.
     */
    public static function logoUrl(): ?string
    {
        $settings = Academy::settings();

        $logo = trim((string) $settings->logo);

        if ($logo === '' || $logo === Setting::SHIPPED_LOGO) {
            return null;
        }

        return File::exists(public_path('uploads/settings/'.$logo))
            ? asset('uploads/settings/'.$logo)
            : null;
    }

    /**
     * Whether the academy has a logo of its own to draw in a header.
     */
    public static function hasLogo(): bool
    {
        return self::logoUrl() !== null;
    }
}
