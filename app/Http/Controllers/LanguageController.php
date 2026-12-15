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
     * The page the switcher was clicked on, unless there is nowhere to go back
     * to or it would send the visitor round in a circle.
     */
    private function backTo(Request $request): string
    {
        $previous = url()->previous();
        $home = route('front.homepage');

        if ($previous === '' || $previous === $request->fullUrl()) {
            return $home;
        }

        return $previous;
    }
}
