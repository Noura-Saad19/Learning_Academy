<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ending a sign-in, the same way in all three areas.
 *
 * One session serves the student, the trainer and the admin guards, so a
 * browser can hold all three at once. Logging one of them out has to end the
 * session they sit in, not just that guard's key: otherwise the id and the
 * token the other identities were opened with stay alive in the same browser.
 */
trait EndsTheSession
{
    /**
     * Sign the guard out and end the session underneath it: the id is thrown
     * away and the CSRF token is replaced, so nothing that was planted or
     * picked up before this point survives.
     */
    protected function endSession(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
