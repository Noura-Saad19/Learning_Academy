<?php

namespace App\Http\Middleware;

use App\Support\LocalTrainerDemo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrainerAuth
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard('trainer');
        $trainer = $guard->user();
        $fingerprint = $request->session()->get('trainer.password_fingerprint');

        if (! $trainer || ! $trainer->email || ! LocalTrainerDemo::canSignIn($trainer->email) || ! $trainer->password || ! is_string($fingerprint)
            || ! hash_equals(self::fingerprint($trainer->password), $fingerprint)) {
            if ($trainer) {
                $guard->logoutCurrentDevice();
                $request->session()->forget('trainer.password_fingerprint');
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('trainer.login');
        }

        // The policies ask the request's user for their answer, and that is the
        // default guard. Inside the trainer workspace that is this trainer.
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('trainer');

        try {
            $response = $next($request);
        } finally {
            // The next request in this process may belong to another area.
            Auth::shouldUse($previous);
        }

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    public static function fingerprint(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, config('app.key'));
    }
}
