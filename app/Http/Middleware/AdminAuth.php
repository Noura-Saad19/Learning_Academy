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
 *
 * The session also carries the password it was opened with, as a fingerprint,
 * the way the trainer workspace keeps its own: a password changed on another
 * device changes the row, and this session is signed out on its next request
 * instead of staying valid.
 */
class AdminAuth
{
    /**
     * The fingerprint of the password hash the signed-in session was opened
     * with.
     */
    public const SESSION_PASSWORD = 'admin_password';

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
        $auth = Auth::guard($guard);

        if (! $auth->check()) {
            return redirect(route('admin.login'));
        }

        $admin = $auth->user();
        $seen = $request->session()->get(self::SESSION_PASSWORD);

        // A session opened before this check existed carries no value; it is
        // left alone rather than signed out. One that carries a value has to
        // match the password on the row it belongs to.
        if ($seen !== null && ! hash_equals((string) $seen, self::fingerprint((string) $admin->getAuthPassword()))) {
            $auth->logout();
            $request->session()->forget(self::SESSION_PASSWORD);
            $request->session()->regenerateToken();

            return redirect(route('admin.login'))
                ->withErrors(['email' => __('messages.profile.session_signed_out')], 'admin');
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

    /**
     * A short value that stands for the password on the row.
     *
     * The session carries this rather than the hash itself, and two sessions
     * opened with the same password produce the same value, which is what makes
     * a password change visible to the sessions that did not make it.
     */
    public static function fingerprint(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, (string) config('app.key'));
    }
}
