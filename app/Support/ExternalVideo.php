<?php

namespace App\Support;

/**
 * The YouTube and Vimeo addresses a lesson may point at.
 *
 * A lesson can carry a link instead of a file, because a real recording is
 * hundreds of megabytes and the machine the academy runs on will not take one.
 * That link is the only place on the site where a trainer's text ends up inside
 * an iframe, so it is never rendered as given: this reads the address, checks it
 * is https and belongs to one of the two services, and builds the embed address
 * itself from the video id. A link to anywhere else, or a javascript: address,
 * is simply not a video, and the form refuses it before it is stored.
 */
class ExternalVideo
{
    /** The hosts a lesson may point at. Nothing else is a video. */
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];
    private const VIMEO_HOSTS = ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

    /** The path segments YouTube puts an id behind. */
    private const YOUTUBE_SEGMENTS = ['embed', 'shorts', 'live', 'v'];

    /**
     * Read an address, or null when it is not a YouTube or Vimeo video.
     *
     * @return array{provider: string, id: string, embed: string}|null
     */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);

        if ($url === '' || strlen($url) > 255) {
            return null;
        }

        $parts = parse_url($url);

        // https only: a player loaded over http is blocked on an https page, and
        // a link that does not parse is not a link.
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = (string) ($parts['path'] ?? '');
        $query = (string) ($parts['query'] ?? '');

        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            $id = self::youtubeId($host, $path, $query);
            $provider = 'youtube';
        } elseif (in_array($host, self::VIMEO_HOSTS, true)) {
            $id = self::vimeoId($path);
            $provider = 'vimeo';
        } else {
            return null;
        }

        if ($id === null) {
            return null;
        }

        return [
            'provider' => $provider,
            'id' => $id,
            'embed' => $provider === 'youtube'
                // The privacy-friendly host: no cookie is set until the student
                // presses play, which is the least a course page should do.
                ? 'https://www.youtube-nocookie.com/embed/'.$id
                : 'https://player.vimeo.com/video/'.$id,
        ];
    }

    /**
     * The id in a YouTube address: youtu.be/<id>, /watch?v=<id>, /embed/<id>,
     * /shorts/<id> or /live/<id>.
     */
    private static function youtubeId(string $host, string $path, string $query): ?string
    {
        if ($host === 'youtu.be') {
            return self::clean(trim($path, '/'));
        }

        $segments = array_values(array_filter(explode('/', $path), fn ($segment) => $segment !== ''));

        if (($segments[0] ?? '') === 'watch') {
            parse_str($query, $parameters);

            return self::clean((string) ($parameters['v'] ?? ''));
        }

        if (count($segments) === 2 && in_array($segments[0], self::YOUTUBE_SEGMENTS, true)) {
            return self::clean($segments[1]);
        }

        return null;
    }

    /**
     * The id in a Vimeo address: vimeo.com/<id>, /<id>/<hash> or
     * player.vimeo.com/video/<id>.
     */
    private static function vimeoId(string $path): ?string
    {
        $segments = array_values(array_filter(explode('/', $path), fn ($segment) => $segment !== ''));

        if (($segments[0] ?? '') === 'video') {
            array_shift($segments);
        }

        return self::clean((string) ($segments[0] ?? ''));
    }

    /**
     * An id is letters, digits, dashes and underscores, and nothing else: it is
     * pasted into an address, so anything that could end the path or start a
     * new one is refused rather than escaped.
     */
    private static function clean(string $id): ?string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,32}$/', $id)) {
            return null;
        }

        return $id;
    }
}
