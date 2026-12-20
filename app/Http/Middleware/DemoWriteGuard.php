<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * A demo account may use the site, with two exceptions that would lock the
 * next visitor out.
 *
 * The demo is there to be used: a visitor signed in as one of the demo accounts
 * adds a course, writes a coupon, decides an enrolment request and sees the
 * result, exactly as the person whose work the demo is showing would. What
 * comes back is not a wall but a schedule: `demo:clean` takes the visitor's work
 * back out every hour (see App\Console\Kernel), so a stranger's work
 * costs the next visitor nothing.
 *
 * Two changes are still refused, because the cleanup that would undo them is up
 * to an hour away, and until it runs the demo is broken for everybody:
 *
 *   1. the demo account's own way in - its password, its address, its name;
 *   2. another account's way in, when the account named is one of the demo
 *      accounts - an admin deleting, archiving or re-addressing the demo
 *      student or trainer.
 *
 * Everything else, including the academy's settings and site content, is open:
 * the cleanup restores those too, and a visitor who cannot try a page cannot see
 * what the demo does.
 *
 * The refusal is answered with the area's own page, inside that area's layout,
 * with a way back to the workspace the visitor was using. A trainer who is
 * stopped in the trainer workspace stays in the trainer workspace.
 */
class DemoWriteGuard
{
    /**
     * The routes that change the signed-in account's own way in.
     */
    private const CREDENTIALS = [
        'student.profile.update',
        'student.profile.password',
        'trainer.profile.update',
        'trainer.profile.password',
        'admin.profile.update',
        'admin.profile.password',
    ];

    /**
     * The routes that change another account's way in, with the request field
     * that names the account and the model that field points at.
     */
    private const ACCOUNTS = [
        'admin.students.delete' => ['id', \App\Models\Student::class],
        'admin.students.update' => ['id', \App\Models\Student::class],
        'admin.students.archive' => ['id', \App\Models\Student::class],
        'admin.trainers.delete' => ['id', \App\Models\Trainer::class],
        'admin.trainers.update' => ['id', \App\Models\Trainer::class],
    ];

    /**
     * The page each area is answered with: its own layout, its own way back.
     */
    private const PAGES = [
        'student' => 'errors/demo-read-only',
        'trainer' => 'errors/demo-read-only-trainer',
        'admin' => 'errors/demo-read-only-admin',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! config('demo.enabled')) {
            return $next($request);
        }

        $route = $request->route();
        $name = $route ? $route->getName() : null;

        if ($name === null) {
            return $next($request);
        }

        $credentials = in_array($name, self::CREDENTIALS, true);
        $account = isset(self::ACCOUNTS[$name]);

        if (! $credentials && ! $account) {
            return $next($request);
        }

        $area = $this->area($request, $name);

        if ($area === null) {
            return $next($request);
        }

        // Naming somebody else's account is allowed unless that account is one
        // of the demo's: a visitor may delete the course they just added, and
        // the reset brings it back either way.
        if ($account && ! $this->targetIsDemo($request, $name)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('errors.demo_read_only.heading')], 403);
        }

        return response()->view(self::PAGES[$area], [], 403);
    }

    /**
     * The area this request is answered by, or null when no demo account is
     * signed in to refuse it.
     *
     * The route's own area is asked first, so a refusal is answered by the area
     * that asked for the change even when the same browser also holds a second
     * area's session. Any other area whose demo account is signed in is asked
     * after that, for a route that does not name its area.
     */
    private function area(Request $request, string $name): ?string
    {
        $areas = array_keys(self::PAGES);
        $own = null;

        foreach ($areas as $role) {
            if ($name === $role || strpos($name, $role.'.') === 0) {
                $own = $role;
                break;
            }
        }

        if ($own !== null && $this->signedInAsDemo($request, $own)) {
            return $own;
        }

        foreach ($areas as $role) {
            if ($role !== $own && $this->signedInAsDemo($request, $role)) {
                return $role;
            }
        }

        return null;
    }

    /**
     * Whether this browser is signed in as the demo account of that area. The
     * three areas have three guards, so the guard comes from config/demo.php
     * rather than from the default one.
     */
    private function signedInAsDemo(Request $request, string $role): bool
    {
        $guard = config('demo.accounts.'.$role.'.guard');

        if ($guard === null) {
            return false;
        }

        $user = $request->user($guard);

        return $user !== null && in_array($this->email($user), $this->demoEmails(), true);
    }

    /**
     * Whether the account a guarded route names is one of the demo accounts.
     */
    private function targetIsDemo(Request $request, string $route): bool
    {
        [$field, $model] = self::ACCOUNTS[$route];

        $id = $request->route($field) ?? $request->input($field);

        if ($id === null || $id === '') {
            return false;
        }

        $email = $model::query()->whereKey($id)->value('email');

        return $email !== null && in_array(strtolower(trim((string) $email)), $this->demoEmails(), true);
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
                $emails[] = strtolower(trim((string) $account['email']));
            }
        }

        return $emails;
    }

    private function email(object $user): string
    {
        return strtolower(trim((string) ($user->email ?? '')));
    }
}
