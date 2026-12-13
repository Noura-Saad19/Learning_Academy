<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;

class StudentVerified
{
    /**
     * Send a student who has not proven their address to the verification page.
     *
     * The framework's own "verified" middleware asks the default guard for the
     * user, which is always empty here, so students get their own.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $student = auth()->guard('student')->user();

        if ($student instanceof MustVerifyEmail && ! $student->hasVerifiedEmail()) {
            return redirect(route('student.verification.notice'))
                ->with('status', __('messages.student.verify_to_request'));
        }

        return $next($request);
    }
}
