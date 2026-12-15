<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click sign-in for the demo accounts.
 *
 * A visitor arriving from a CV should see the site, not type a password. The
 * demo page offers one button per role and this controller signs that role in
 * on its own guard: student, trainer and admin are separate guards here, so
 * each account is signed in on the guard config/demo.php names.
 *
 * Two things keep this a demo and not a hole. The routes answer 404 unless
 * DEMO_MODE is on, so a normal installation has no such door. And the only
 * accounts they can sign in are the ones written in config/demo.php: the role
 * comes from the route, the account and its model come from the config, and no
 * request input picks an email.
 */
class DemoLoginController extends Controller
{
    /**
     * The page that offers the buttons.
     *
     * @return \Illuminate\View\View
     */
    public function show()
    {
        abort_unless(config('demo.enabled'), 404);

        return view('demo.login', ['accounts' => config('demo.accounts')]);
    }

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

        abort_unless(is_array($account) && isset($account['email'], $account['guard'], $account['model']), 404);

        $user = $account['model']::where('email', $account['email'])->first();

        abort_if($user === null, 404);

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
