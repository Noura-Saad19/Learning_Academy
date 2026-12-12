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
 */
class LanguageController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(SetLocale::isSupported($locale), 404);

        $request->session()->put(SetLocale::SESSION_KEY, $locale);
        App::setLocale($locale);

        // Signed-in people carry their language with the account as well, so
        // it is still there in a new browser or after the session expires.
        foreach (SetLocale::GUARDS as $guard) {
            $user = $request->user($guard);

            if ($user !== null) {
                $user->forceFill(['locale' => $locale])->save();
            }
        }

        // The browser keeps the choice too, so a page that matches no route
        // and starts no session is still answered in the right language.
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
