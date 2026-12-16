<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * A demo account is for looking at the site, not for changing it.
 *
 * While DEMO_MODE is on, a request that would write - anything but a read - is
 * refused when the visitor is signed in as one of the demo accounts. The page
 * says so in words, so a visitor who presses the enrol button understands it is
 * the demo and not their own mistake.
 *
 * Two doors stay open: the demo sign-in itself, and signing out. A visitor who
 * cannot leave is worse than one who cannot enrol.
 *
 * The rule is written on the accounts in config/demo.php rather than on a role,
 * so it names the same three accounts the demo login does, and an installation
 * that renames them keeps the same rule.
 *
 * The refusal is answered with its own page (errors/demo-read-only) rather than
 * a bare 403, so every other forbidden answer on the site keeps the one it had.
 */
class DemoReadOnly
{
    /** The methods that change nothing. */
    private const READING = ['GET', 'HEAD', 'OPTIONS'];

    /** The routes a demo visitor still needs: the sign-in itself, and out. */
    private const ALLOWED = [
        'demo.login',
        'student.logout',
        'trainer.logout',
        'admin.logout',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! config('demo.enabled') || in_array($request->method(), self::READING, true)) {
            return $next($request);
        }

        $route = $request->route();

        if (in_array($route ? $route->getName() : null, self::ALLOWED, true)) {
            return $next($request);
        }

        if (! $this->signedInAsDemo($request)) {
            return $next($request);
        }

        // A script that asks as it goes (the lesson player reports its
        // position) gets the sentence, not a page.
        if ($request->expectsJson()) {
            return response()->json(['message' => __('errors.demo_read_only.title')], 403);
        }

        // Its own page, not the framework's 403: every other forbidden answer
        // on the site keeps the one it had, and this one says why it is here.
        return response()->view('errors/demo-read-only', [], 403);
    }

    /**
     * Whether this request carries one of the demo accounts on any guard. The
     * three areas have three guards, so each one the config names is asked.
     */
    private function signedInAsDemo(Request $request): bool
    {
        $emails = $this->demoEmails();

        if ($emails === []) {
            return false;
        }

        foreach ((array) config('demo.accounts', []) as $account) {
            if (empty($account['guard'])) {
                continue;
            }

            $user = $request->user($account['guard']);

            if ($user !== null && in_array(strtolower(trim((string) $user->email)), $emails, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The addresses of the demo accounts, whichever area they belong to.
     *
     * @return array<int, string>
     */
    private function demoEmails(): array
    {
        $emails = [];

        foreach ((array) config('demo.accounts', []) as $account) {
            if (! empty($account['email'])) {
                $emails[] = strtolower(trim($account['email']));
            }
        }

        return $emails;
    }
}
