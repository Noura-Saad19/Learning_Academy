<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Counts failed sign-in attempts for one email address from one IP and locks
 * that pair once it has used up its attempts.
 *
 * The key is built from the email and the IP rather than the session, so the
 * limit survives a cleared cookie jar. Counting the two together means one
 * visitor cannot lock somebody else out from their own machine, and one address
 * cannot be sprayed from a single IP.
 *
 * The admin sign-in carries the same logic in its own controller today; once
 * that work lands, it can use this trait instead.
 */
trait ThrottlesLogins
{
    /**
     * Failed attempts allowed for one email address from one IP.
     *
     * @var int
     */
    protected $maxLoginAttempts = 5;

    /**
     * How long a lock lasts, and the window the attempts are counted over.
     *
     * @var int
     */
    protected $loginLockMinutes = 15;

    protected function tooManyLoginAttempts(string $prefix, string $email, ?string $ip): bool
    {
        return RateLimiter::tooManyAttempts(
            $this->loginThrottleKey($prefix, $email, $ip),
            $this->maxLoginAttempts
        );
    }

    /**
     * The message shown while the pair is locked. It counts down from the real
     * remaining time, so the visitor is told what to expect.
     */
    protected function loginLockoutMessage(string $prefix, string $email, ?string $ip): string
    {
        $seconds = RateLimiter::availableIn($this->loginThrottleKey($prefix, $email, $ip));
        $minutes = max(1, (int) ceil($seconds / 60));

        return 'Too many failed sign-in attempts. Please wait '.$minutes.' minute'
            .($minutes === 1 ? '' : 's').' and try again.';
    }

    /**
     * Count one failed attempt and return the message to show for it.
     */
    protected function recordFailedLogin(string $prefix, string $email, ?string $ip): string
    {
        $key = $this->loginThrottleKey($prefix, $email, $ip);

        RateLimiter::hit($key, $this->loginLockMinutes * 60);

        return $this->loginFailureMessage(RateLimiter::attempts($key));
    }

    /**
     * Forget the attempts for a pair after a good sign-in, so earlier typos do
     * not creep up on whoever is signing in.
     */
    protected function clearFailedLogins(string $prefix, string $email, ?string $ip): void
    {
        RateLimiter::clear($this->loginThrottleKey($prefix, $email, $ip));
    }

    protected function loginFailureMessage(int $attempts): string
    {
        $left = max(0, $this->maxLoginAttempts - $attempts);

        if ($left === 0) {
            return 'These credentials do not match our records.';
        }

        return 'These credentials do not match our records. '.$left.' attempt'
            .($left === 1 ? '' : 's').' left before this address is locked for '
            .$this->loginLockMinutes.' minutes.';
    }

    private function loginThrottleKey(string $prefix, string $email, ?string $ip): string
    {
        return $prefix.'|'.Str::lower($email).'|'.$ip;
    }
}
