<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * The dashboard's front door.
 *
 * Authentication is the admin guard and nothing else: a visitor is sent to the
 * dashboard login, and a session opened in the student or trainer area is not
 * an admin. Authorisation is not this middleware's job any more; it hands the
 * request on as the admin and the gates and policies answer for each action.
 */
class AdminAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $guard = null)
    {
        $guard = $guard ?: 'admin';

        if (! Auth::guard($guard)->check()) {
            return redirect(route('admin.login'));
        }

        // The gates and policies ask the request's user for their answer, and
        // that is the default guard. Inside the dashboard that is this admin.
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse($guard);

        try {
            Gate::authorize('access-admin');

            return $next($request);
        } finally {
            // The next request in this process may belong to another area.
            Auth::shouldUse($previous);
        }
    }
}
