<?php

namespace App\Rules;

use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Refuses a password that is known to have appeared in a data breach.
 *
 * The password itself never leaves the server. Only the first five characters
 * of its SHA-1 hash are sent to the Pwned Passwords range API, which answers
 * with every hash suffix that starts with those five characters; the suffix is
 * looked up in that reply. That is the k-anonymity range approach the service
 * documents, and it means the service learns the first five hash characters and
 * nothing else.
 */
class NotABreachedPassword implements Rule
{
    /**
     * Seconds to wait for the breach service before giving up on it. Kept short
     * because a registration form is waiting on the answer.
     */
    public const TIMEOUT_SECONDS = 2;

    public const RANGE_URL = 'https://api.pwnedpasswords.com/range/';

    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $hash = strtoupper(sha1((string) $value));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);

        $range = $this->range($prefix);

        // Fail open. If the service cannot be reached, answers slowly, or
        // answers with an error, the password is accepted and the rest of the
        // password rules still apply. A registration must not be lost because
        // a third party is down.
        if ($range === null) {
            return true;
        }

        foreach (preg_split('/\R/', $range) as $line) {
            $parts = explode(':', trim($line));

            if (count($parts) !== 2) {
                continue;
            }

            // Padded replies carry entries with a count of zero; they are not
            // breaches.
            if (strtoupper($parts[0]) === $suffix && (int) $parts[1] > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return string
     */
    public function message()
    {
        return 'This password has appeared in a known data breach. Please choose a different one.';
    }

    /**
     * The breach service's reply for one hash prefix, or null when the answer
     * cannot be trusted (no connection, a timeout, or a non-success status).
     *
     * @param  string  $prefix
     * @return string|null
     */
    private function range($prefix)
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                // Laravel 8 has no connectTimeout(); the Guzzle option is how
                // the connection itself is capped. Calling a method this
                // version does not have threw, was caught below, and quietly
                // turned the whole check into a no-op.
                ->withOptions(['connect_timeout' => self::TIMEOUT_SECONDS])
                ->withHeaders([
                    // Adds fake entries with a zero count, so the reply cannot
                    // be used to work out which password was asked about.
                    'Add-Padding' => 'true',
                    'User-Agent' => config('app.name', 'Etrain').' password check',
                ])
                ->get(self::RANGE_URL.$prefix);
        } catch (ConnectionException | TransferException $e) {
            // Only a transport problem may mean "no answer". Anything else is a
            // fault in this class and has to surface instead of failing open,
            // which is how the missing method above stayed invisible.
            return null;
        }

        return $response->successful() ? $response->body() : null;
    }
}
