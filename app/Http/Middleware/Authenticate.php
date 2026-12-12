<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        // This application has no "login" route: the two areas have their own.
        if (! $request->expectsJson()) {
            return $request->is('dashboard', 'dashboard/*')
                ? route('admin.login')
                : route('student.login');
        }
    }
}
