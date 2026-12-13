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
     * The course a visitor was looking at when they registered, kept until the
     * verification link brings them back to it.
     */
    public const INTENDED_COURSE = 'intended_course';

    /**
     * The address the last confirmation link went to. Whoever lands on the page
     * that says a link was sent is not signed in yet, so the session is the
     * only place that knows which address the page is about.
     */
    public const SESSION_VERIFY_EMAIL = 'student_verify_email';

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
                ->withErrors(['email' => __('messages.student.password_changed_session')]);
        }

        return $next($request);
    }
}
