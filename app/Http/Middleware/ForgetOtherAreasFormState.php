<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * One area's form state does not follow a visitor into another area.
 *
 * A session carries one bag of validation errors and one set of typed values
 * back from the last form that failed. That is right while the visitor stays in
 * the area they were using, and wrong the moment they open a different area's
 * page: a trainer's failed sign-in used to print its own error on the student
 * sign-in page and fill that page's address field with the trainer's address.
 *
 * The rule is the page being opened, not the form that failed: a GET that
 * enters a different area than the last request belonged to forgets the errors
 * and the carried-back input, so that page opens clean. Nothing is forgotten on
 * a POST - that is the request whose answer belongs to the area it was sent
 * from - and nothing is forgotten while the visitor stays inside one area, so a
 * failed form still shows its own message where it was sent.
 */
class ForgetOtherAreasFormState
{
    /**
     * The session key that remembers the area of the last request.
     */
    public const SESSION_AREA = 'form_state_area';

    /**
     * What a page of another area must not inherit.
     *
     * The flash a form leaves behind is the same kind of state as its errors:
     * "Your details have been saved." belongs to the page that follows that
     * form, not to a page of another area. The one-notice keys a page sets for
     * itself are deliberately not listed here; they are read on the page that
     * follows the form inside the same flow.
     */
    private const FORGET_ON_ENTRY = ['errors', '_old_input', 'status'];

    public function handle(Request $request, Closure $next)
    {
        $area = $this->area($request);

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $recorded = $request->session()->get(self::SESSION_AREA);

            if ($recorded !== null && $recorded !== $area) {
                $request->session()->forget(self::FORGET_ON_ENTRY);
            }
        }

        // A POST records the area it was sent from, so the page it redirects to
        // is the same area and keeps what the form left.
        $request->session()->put(self::SESSION_AREA, $area);

        return $next($request);
    }

    /**
     * The area a request belongs to: the named route's prefix, or the first
     * segment of the address when the route has no name.
     */
    private function area(Request $request): string
    {
        $route = $request->route();
        $name = $route !== null ? (string) $route->getName() : '';

        foreach (['student', 'trainer', 'admin'] as $area) {
            if (strpos($name, $area.'.') === 0) {
                return $area;
            }
        }

        if ($name !== '') {
            return 'front';
        }

        $segment = (string) $request->segment(1);

        if ($segment === 'student') {
            return 'student';
        }

        if ($segment === 'trainer') {
            return 'trainer';
        }

        if ($segment === 'dashboard') {
            return 'admin';
        }

        return 'front';
    }
}
