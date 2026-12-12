<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StudentAuth
{
    /**
     * The password hash the signed-in session was opened with. A session whose
     * value no longer matches the row belongs to a password that has been
     * changed since, so it is signed out instead of kept alive.
     */
    public const SESSION_PASSWORD = 'student_password';

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $guard = null)
    {
        if (! auth()->guard($guard)->check()) {
            return redirect(route('student.login'));
        }

        $student = auth()->guard($guard)->user();
        $seen = $request->session()->get(self::SESSION_PASSWORD);

        // A session opened before this check existed carries no value; it is
        // left alone rather than signed out.
        if ($seen !== null && ! hash_equals((string) $seen, (string) $student->getAuthPassword())) {
            auth()->guard($guard)->logout();
            $request->session()->forget(self::SESSION_PASSWORD);
            $request->session()->regenerateToken();

            return redirect(route('student.login'))
                ->withErrors(['email' => 'Your password was changed, so this session was signed out. Log in with the new password.']);
        }

        return $next($request);
    }
}
