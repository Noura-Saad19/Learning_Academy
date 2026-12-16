<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ForgetOtherAreasFormState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click sign-in for the demo accounts.
 *
 * A visitor arriving from a CV should see the site, not type a password. Each
 * sign-in page carries a button for its own area, and this controller signs
 * that area's account in on its own guard: student, trainer and admin are
 * separate guards here, so each account is signed in on the guard
 * config/demo.php names.
 *
 * Two things keep this a demo and not a hole. The route answers 404 unless
 * DEMO_MODE is on, so a normal installation has no such door. And the only
 * accounts it can sign in are the ones written in config/demo.php: the role
 * comes from the route, the account and its model come from the config, and no
 * request input picks an email. The button itself carries nothing.
 */
class DemoLoginController extends Controller
{
    /**
     * Sign in as the demo account for one role.
     *
     * @param  string  $role
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(Request $request, $role)
    {
        abort_unless(config('demo.enabled'), 404);

        $account = config('demo.accounts.'.$role);

        abort_unless(is_array($account) && isset($account['email'], $account['guard'], $account['model'], $account['home']), 404);

        $user = $account['model']::where('email', $account['email'])->first();

        // A copy of the site with the switch on but no seeded account of this
        // kind says so, and points at the form that would work instead.
        if ($user === null || ($account['guard'] === 'trainer' && ! $user->password)) {
            // This route belongs to no area, and the site does not carry one
            // area's form state into another (ForgetOtherAreasFormState). The
            // page being opened is the area's own sign-in page, so the hand-over
            // names that area; without it the message would be dropped on the
            // way and the form would open with no explanation.
            $request->session()->put(ForgetOtherAreasFormState::SESSION_AREA, $account['guard']);

            return redirect()
                ->route($account['guard'].'.login')
                ->withErrors(['email' => __('demo.account_missing')]);
        }

        Auth::guard($account['guard'])->login($user);

        $request->session()->regenerate();

        // The trainer workspace checks a fingerprint of the stored password on
        // every request (TrainerAuth), so a trainer signed in any other way
        // would be sent straight back to the login form. Set it the same way
        // the password login does.
        if ($account['guard'] === 'trainer') {
            $request->session()->put(
                'trainer.password_fingerprint',
                \App\Http\Middleware\TrainerAuth::fingerprint($user->password)
            );
        }

        return redirect($account['home']);
    }
}
