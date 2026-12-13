<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAuth;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Failed attempts allowed for one email address from one IP before the pair
     * is locked. Counting the email with the IP means one visitor cannot lock
     * the real admin out from their own machine, and one address cannot be
     * sprayed from a single IP.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * How long a lock lasts, and the window the attempts are counted over.
     */
    private const LOCK_MINUTES = 15;

    private const DECAY_SECONDS = self::LOCK_MINUTES * 60;

    public function login()
    {
        return view('admin.auth.login');
    }

    public function doLogin(LoginRequest $request)
    {
        $data = $request->validated();

        $throttleKey = $this->throttleKey($data['email'], $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->lockoutMessage(RateLimiter::availableIn($throttleKey))], 'admin');
        }

        if (!auth()->guard('admin')->attempt(['email' => $data['email'], 'password' => $data['password']])) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->failureMessage(RateLimiter::attempts($throttleKey))], 'admin');
        }

        // A good sign-in wipes the record, so earlier typos do not creep up on
        // whoever is signing in.
        RateLimiter::clear($throttleKey);

        // A new session id on sign-in, and the fingerprint of the password this
        // session was opened with: a password changed on another device changes
        // the row, and AdminAuth signs this session out on its next request.
        $request->session()->regenerate();
        $request->session()->put(
            AdminAuth::SESSION_PASSWORD,
            AdminAuth::fingerprint((string) auth()->guard('admin')->user()->getAuthPassword())
        );

        return redirect(route('admin.home'));
    }

    public function logout(Request $request)
    {
        auth()->guard('admin')->logout();

        // The session id and the CSRF token go with the sign-in, so a session
        // planted before it cannot be picked up again afterwards.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(route('admin.login'));
    }

    /**
     * One bucket per email address and IP, so the limit follows the pair rather
     * than the session and survives a cleared cookie jar.
     */
    private function throttleKey(string $email, ?string $ip): string
    {
        return 'admin-login|'.Str::lower($email).'|'.$ip;
    }

    private function lockoutMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return __('messages.login.locked', [
            'minutes' => trans_choice('messages.minutes', $minutes, ['count' => $minutes]),
        ]);
    }

    private function failureMessage(int $attempts): string
    {
        $left = max(0, self::MAX_ATTEMPTS - $attempts);

        if ($left === 0) {
            return __('messages.login.credentials');
        }

        return __('messages.login.credentials_left', [
            'attempts' => trans_choice('messages.attempts', $left, ['count' => $left]),
            'minutes' => self::LOCK_MINUTES,
        ]);
    }
}
