<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/**
 * Applies the language of the current request, one area at a time.
 *
 * The site has four areas - the dashboard, the student area, the trainer
 * workspace and the public pages - and each remembers its own language. That is
 * what makes two tabs in one browser behave: an admin who switches the dashboard
 * to Arabic does not change the student tab beside it, and does not change the
 * language saved on the student's account.
 *
 * Within one area the order is:
 *
 *   1. the language chosen for this area in this session;
 *   2. the language saved on this area's account;
 *   3. the cookie, which is what a visitor who has never signed in has;
 *   4. the language the browser asks for;
 *   5. the application default.
 *
 * The account comes before the cookie on purpose. The cookie belongs to the
 * browser, so it says what this machine last chose; the account belongs to the
 * person, so it says what they chose wherever they are. A stale cookie must not
 * beat the account, or the saved language would never follow anybody anywhere.
 */
class SetLocale
{
    /**
     * The areas of the site. Each has its own remembered language.
     */
    public const AREAS = ['admin', 'student', 'trainer', 'guest'];

    /**
     * The session key prefix. The area is appended, so the keys never collide:
     * locale.admin and locale.student are two separate answers.
     */
    public const SESSION_PREFIX = 'locale.';

    /**
     * The same choice, kept on the browser as well, because a request that
     * matches no route never starts a session and still has to know which
     * language to answer in. For a signed-in person it is the last resort, not
     * an override.
     */
    public const COOKIE_NAME = 'locale';

    /**
     * The languages the site is translated into. Anything else is refused, so
     * a hand-edited URL cannot point the translator at a folder that is not
     * there.
     */
    public const SUPPORTED = ['en', 'ar'];

    /**
     * The guard that answers for each area. The public pages have no account,
     * so there is nothing to ask.
     */
    public const GUARDS = [
        'admin' => 'admin',
        'student' => 'student',
        'trainer' => 'trainer',
    ];

    /**
     * The guards whose table carries a locale column. A trainer has none, so a
     * trainer's language lives in the session and the cookie only.
     */
    public const STORED = ['admin', 'student'];

    /**
     * The route-name prefixes that say which area a request belongs to.
     */
    public const ROUTE_PREFIXES = [
        'admin' => 'admin.',
        'student' => 'student.',
        'trainer' => 'trainer.',
    ];

    /**
     * The first path segment of each area, for a request whose route name does
     * not say it: the language switcher itself is one address for the whole
     * site, so it has to look at the page the visitor came from.
     */
    public const PATH_PREFIXES = [
        'admin' => 'dashboard',
        'student' => 'student',
        'trainer' => 'trainer',
    ];

    public function handle(Request $request, Closure $next)
    {
        App::setLocale($this->resolve($request));

        // Carbon reads its own locale, and it draws the month names in the
        // date columns of the tables.
        Carbon::setLocale(App::getLocale());

        return $next($request);
    }

    /**
     * The language this request should be answered in.
     */
    public function resolve(Request $request): string
    {
        return self::localeFor($request);
    }

    /**
     * The same answer, without an instance, so the error handler can ask it for
     * an address that never reached the middleware.
     */
    public static function localeFor(Request $request): string
    {
        $area = self::areaFor($request);

        $session = $request->hasSession() ? $request->session()->get(self::sessionKey($area)) : null;

        if (self::isSupported($session)) {
            return $session;
        }

        $account = self::accountLocale($request, $area);

        if (self::isSupported($account)) {
            return $account;
        }

        $cookie = $request->cookie(self::COOKIE_NAME);

        if (self::isSupported($cookie)) {
            return $cookie;
        }

        return self::fromBrowser($request) ?? config('app.locale');
    }

    /**
     * The language saved on the account that belongs to this area, if there is
     * one and it has chosen.
     */
    public static function accountLocale(Request $request, string $area): ?string
    {
        $guard = self::GUARDS[$area] ?? null;

        if ($guard === null) {
            return null;
        }

        $user = $request->user($guard);

        return $user === null ? null : ($user->locale ?? null);
    }

    /**
     * Which area a request belongs to: the route name says it, and when it does
     * not - the language switcher, an address that matches nothing - the path
     * does.
     */
    public static function areaFor(Request $request): string
    {
        $route = $request->route();
        $name = $route === null ? null : $route->getName();

        $byName = self::areaForRouteName($name);

        if ($byName !== null) {
            return $byName;
        }

        return self::areaForPath($request->path());
    }

    public static function areaForRouteName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        foreach (self::ROUTE_PREFIXES as $area => $prefix) {
            if (strpos($name, $prefix) === 0) {
                return $area;
            }
        }

        return null;
    }

    public static function areaForPath(string $path): string
    {
        $first = explode('/', trim($path, '/'))[0] ?? '';

        foreach (self::PATH_PREFIXES as $area => $prefix) {
            if ($first === $prefix) {
                return $area;
            }
        }

        return 'guest';
    }

    /**
     * The area the language switcher is acting for.
     *
     * The switcher is one address for the whole site, so the page it was
     * clicked on decides: the address the visitor came from, and when there is
     * none, the address they are on.
     */
    public static function areaForSwitch(Request $request): string
    {
        // The switcher's own link carries the area, so a browser that sends no
        // referer still changes the right one.
        $asked = $request->query('area');

        if (is_string($asked) && in_array($asked, self::AREAS, true)) {
            return $asked;
        }

        $previous = $request->headers->get('referer');

        if (is_string($previous) && $previous !== '') {
            $path = parse_url($previous, PHP_URL_PATH);

            if (is_string($path) && $path !== '') {
                $area = self::areaForPath($path);

                // The switcher's own address says nothing; fall through to the
                // request when that is all the referer is.
                if ($area !== 'guest' || ! self::isSwitchPath($path)) {
                    return $area;
                }
            }
        }

        return self::areaForPath($request->path());
    }

    private static function isSwitchPath(string $path): bool
    {
        return strpos(trim($path, '/'), 'language/') === 0;
    }

    public static function sessionKey(string $area): string
    {
        return self::SESSION_PREFIX.(in_array($area, self::AREAS, true) ? $area : 'guest');
    }

    /**
     * The first language the browser asks for that the site actually has.
     */
    private static function fromBrowser(Request $request): ?string
    {
        $header = (string) $request->headers->get('Accept-Language', '');

        foreach (explode(',', $header) as $part) {
            // "ar-EG;q=0.9" is Arabic, and the region does not matter here.
            $tag = strtolower(trim(explode(';', $part)[0]));
            $language = explode('-', $tag)[0];

            if (self::isSupported($language)) {
                return $language;
            }
        }

        return null;
    }

    public static function isSupported($locale): bool
    {
        return is_string($locale) && in_array($locale, self::SUPPORTED, true);
    }
}
