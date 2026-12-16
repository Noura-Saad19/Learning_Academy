<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * The one place the language changes.
 *
 * It is a plain GET so the switcher works without JavaScript, and it sends the
 * visitor back to the page they were reading, in the new language.
 *
 * It changes the language of the area it was clicked in, and of nothing else.
 * The dashboard and the student area are two different areas with two different
 * remembered languages, so an admin switching the dashboard to Arabic leaves the
 * student tab - and the student's saved language - exactly as they were.
 */
class LanguageController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(SetLocale::isSupported($locale), 404);

        // The switcher is one address for the whole site, so the area travels
        // with the click. The link carries it; a hand-typed address falls back
        // to the page the visitor came from, and then to the address itself.
        $area = SetLocale::areaForSwitch($request);

        $request->session()->put(SetLocale::sessionKey($area), $locale);
        App::setLocale($locale);

        // Only the account that belongs to this area is written. A person signed
        // in as an admin in one tab and as a student in another is two accounts,
        // and one of them must never rewrite the other.
        $guard = SetLocale::GUARDS[$area] ?? null;

        if ($guard !== null && in_array($guard, SetLocale::STORED, true)) {
            $user = $request->user($guard);

            if ($user !== null) {
                $user->forceFill(['locale' => $locale])->save();
            }
        }

        // The browser keeps the choice too, so a page that matches no route
        // and starts no session is still answered in the right language. For a
        // signed-in person it is only a fallback: the account wins.
        return redirect($this->backTo($request))
            ->withCookie(cookie()->forever(SetLocale::COOKIE_NAME, $locale));
    }

    /**
     * The pages that answer JSON rather than a page.
     *
     * The student and dashboard areas poll their notification feed every few
     * seconds, and the searchable selects ask their own endpoints as somebody
     * types. None of them is a page anybody can read, and the feed is what the
     * session's "last page" used to hold, which is how the switcher ended up
     * sending people to raw JSON.
     */
    private const ENDPOINTS = [
        '/student/notifications/feed',
        '/dashboard/notifications/feed',
    ];

    /**
     * The page the switcher was clicked on, or the area's own home when there
     * is no usable page to go back to.
     */
    private function backTo(Request $request): string
    {
        return $this->pageFrom($request) ?? $this->homeFor(SetLocale::areaForSwitch($request));
    }

    /**
     * The page the switcher was clicked on, read from the browser's own Referer.
     *
     * The session's last address is not used: it is whatever request came last,
     * which in the student area is the notification poll and not the page the
     * visitor is reading. The Referer is the page itself, and it is checked
     * before it is followed - same site, a page rather than an endpoint, and not
     * the switcher's own address, which would send the visitor round in a
     * circle.
     */
    private function pageFrom(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer');

        if ($referer === '') {
            return null;
        }

        $parts = parse_url($referer);

        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        // Only this site: a switcher on somebody else's page is not this site's
        // business, and an open redirect is a phishing tool.
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        if ($scheme !== $request->getScheme()
            || strtolower((string) $parts['host']) !== strtolower($request->getHost())
            || $port !== (int) $request->getPort()) {
            return null;
        }

        $path = '/'.ltrim((string) ($parts['path'] ?? ''), '/');

        if ($path === '/' || $this->isEndpoint($path) || strpos(ltrim($path, '/'), 'language/') === 0) {
            return null;
        }

        $query = (string) ($parts['query'] ?? '');

        // The query is kept: a filter, a page number or a search is part of the
        // page the visitor was reading.
        return $request->getSchemeAndHttpHost().$path.($query === '' ? '' : '?'.$query);
    }

    /**
     * Whether this address answers JSON rather than a page.
     */
    private function isEndpoint(string $path): bool
    {
        if (in_array($path, self::ENDPOINTS, true)) {
            return true;
        }

        return strpos($path, '/search/') !== false;
    }

    /**
     * Where the area starts, for a click with no page behind it.
     */
    private function homeFor(string $area): string
    {
        if ($area === 'admin') {
            return route('admin.home');
        }

        if ($area === 'student') {
            return route('student.enrollments');
        }

        if ($area === 'trainer') {
            return route('trainer.dashboard');
        }

        return route('front.homepage');
    }
}
