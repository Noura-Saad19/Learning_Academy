<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/**
 * Applies the language of the current request.
 *
 * The choice is remembered twice: in the session, so the very next request
 * already speaks the right language, and on the account, so it follows the
 * person to another browser. A visitor who has never chosen gets their saved
 * account language, then the language their browser asks for, then the
 * application default.
 */
class SetLocale
{
    /**
     * Where the visitor's choice is kept for the session.
     */
    public const SESSION_KEY = 'locale';

    /**
     * The same choice, kept on the browser as well, because a request that
     * matches no route never starts a session and still has to know which
     * language to answer in.
     */
    public const COOKIE_NAME = 'locale';

    /**
     * The languages the site is translated into. Anything else is refused, so
     * a hand-edited URL cannot point the translator at a folder that is not
     * there.
     */
    public const SUPPORTED = ['en', 'ar'];

    /**
     * The guards that carry a language on the account.
     */
    public const GUARDS = ['admin', 'student'];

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
        $session = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        if (self::isSupported($session)) {
            return $session;
        }

        $cookie = $request->cookie(self::COOKIE_NAME);

        if (self::isSupported($cookie)) {
            return $cookie;
        }

        foreach (self::GUARDS as $guard) {
            $user = $request->user($guard);

            if ($user !== null && self::isSupported($user->locale ?? null)) {
                return $user->locale;
            }
        }

        return self::fromBrowser($request) ?? config('app.locale');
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
