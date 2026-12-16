<?php

namespace App\Support;

/**
 * The map on the contact page.
 *
 * The academy pastes Google Maps' own embed code into the settings page, and
 * that code is HTML. Printing it as it was pasted meant whoever could save the
 * settings could put a script on the contact page - and on every other page that
 * prints the same row - for every visitor to run. So the code is never printed:
 * the address is read out of it, held to Google Maps over https, and the iframe
 * is built here from that address alone, escaped. Anything else is no map.
 *
 * This is the same shape as App\Support\ExternalVideo: a trainer's text that
 * ends up inside an iframe is parsed and rebuilt rather than trusted.
 */
class MapEmbed
{
    /**
     * The hosts an embed may point at: Google Maps, on any of its country
     * domains (google.com, google.com.eg, google.co.uk).
     */
    private const HOST = '/^(www\.|maps\.)?google\.[a-z]{2,3}(\.[a-z]{2})?$/i';

    /**
     * The address inside the pasted code, or null when there is no usable one.
     *
     * Accepts what the settings page actually receives: the whole embed code, or
     * the bare address someone copied out of it.
     */
    public static function source(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $candidate = $value;

        if (stripos($value, '<iframe') !== false) {
            // The address is the only part of the pasted code that is used; the
            // rest of it, and anything else the paste carried, is dropped.
            if (! preg_match('/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $value, $matches)) {
                return null;
            }

            $candidate = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        }

        $parts = parse_url($candidate);

        if (! is_array($parts)) {
            return null;
        }

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($host === '' || ! preg_match(self::HOST, $host)) {
            return null;
        }

        // A Google address that is not a map is not a map.
        if (stripos((string) ($parts['path'] ?? ''), '/maps') !== 0) {
            return null;
        }

        return $candidate;
    }

    /**
     * The iframe for the settings row, or an empty string when the row holds no
     * usable map.
     */
    public static function render(?string $value, string $title = ''): string
    {
        $source = self::source($value);

        if ($source === null) {
            return '';
        }

        return '<iframe src="'.e($source).'" title="'.e($title).'" width="100%" height="450"'
            .' style="border:0;" loading="lazy" allowfullscreen'
            .' referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}
