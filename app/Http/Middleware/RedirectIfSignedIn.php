<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Send somebody who is already signed in to the area they are signed in to.
 *
 * The framework's "guest" middleware redirects to RouteServiceProvider::HOME,
 * one address for every guard, so it cannot send a student to the student area
 * and an admin to the dashboard. This one is told both: the guard to ask, and
 * the route name that guard's user belongs at.
 *
 * It is what keeps the sign-in and register forms away from a visitor who
 * already has a session. Those forms carry a CSRF token that belongs to the
 * session they were rendered in, so a form left open in one tab while another
 * tab signs in is sent back with a token that no longer matches. The post is
 * answered with the state the visitor is in (see App\Exceptions\Handler), but
 * the form should never have been served in the first place.
 */
class RedirectIfSignedIn
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $guard  The guard to ask, such as "student".
     * @param  string  $route  The route name that guard's user belongs at.
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $guard, $route)
    {
        if (auth()->guard($guard)->check()) {
            return redirect()->route($route);
        }

        return $next($request);
    }
}
