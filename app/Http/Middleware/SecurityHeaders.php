<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The headers a browser reads before it decides what a page may do.
 *
 * The site is served over https only, and the session cookie is the one thing a
 * script on the page could steal. These headers are the second lock on the same
 * door: the cookie cannot be read from script (HttpOnly, config/session.php),
 * cannot travel over http (Secure, same file), and a page that is not this site
 * cannot be framed, sniffed into a different type, or asked where its visitor
 * came from.
 *
 * The Content-Security-Policy is deliberately the loose starting point rather
 * than the end state. The pages are Blade templates with inline scripts and
 * inline event handlers, and the dashboard loads Bootstrap from a CDN, so a
 * policy that forbade inline script would silently break the whole dashboard -
 * every dropdown, every confirm - while looking correct in the headers. This
 * policy closes the two things that matter most (no object embeds, nothing may
 * frame this site, forms may only post here) and names the one outside host the
 * pages actually use. Tightening it to a nonce means moving the inline scripts
 * into files, which is its own change.
 *
 * HSTS is sent on every response. A browser ignores it on a plain-http answer
 * (RFC 6797), so it costs nothing locally, and it is present from the first
 * https response whether or not a proxy in front of the app forwards the scheme.
 */
class SecurityHeaders
{
    /**
     * The policy, as one string. Every source is named; nothing is a wildcard.
     *
     * The two Pusher hosts in connect-src are what the live notification push
     * needs when the four PUSHER_APP_* values are set: the client opens a
     * websocket to ws-{cluster}.pusher.com and falls back to the same cluster's
     * SockJS endpoint when a network will not carry the websocket. They are the
     * `eu` hosts, the cluster the academy's app is in, so a different cluster
     * means these two names change with it. The client script itself is loaded
     * from cdn.jsdelivr.net, which script-src already allows, so that directive
     * needs nothing for this feature.
     */
    private const CSP = "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        ."style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
        ."font-src 'self' data: https://fonts.gstatic.com; "
        ."img-src 'self' data:; "
        ."frame-src https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.google.com https://maps.google.com; "
        ."connect-src 'self' wss://ws-eu.pusher.com https://sockjs-eu.pusher.com; "
        ."form-action 'self'; "
        ."frame-ancestors 'self'; "
        ."base-uri 'self'; "
        ."object-src 'none'";

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $headers = [
            // The browser must not second-guess a Content-Type, which is what
            // turns an uploaded file into a page that runs.
            'X-Content-Type-Options' => 'nosniff',
            // Nobody frames this site, so a form on it cannot be covered by a
            // transparent layer on somebody else's page.
            'X-Frame-Options' => 'SAMEORIGIN',
            // Other sites learn that a visitor came from here, not what page.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => self::CSP,
            // One year, subdomains included. Ignored on a plain-http answer.
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
        ];

        foreach ($headers as $name => $value) {
            // A response that already decided its own value keeps it: the file
            // and video routes set their own type rules.
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
