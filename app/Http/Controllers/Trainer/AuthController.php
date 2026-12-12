<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use App\Http\Middleware\TrainerAuth;
use App\Support\LocalTrainerDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ThrottlesLogins;

    private const THROTTLE_PREFIX = 'trainer-login';

    public function show()
    {
        return view('trainer.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|email|max:191',
            'password' => 'required|string|max:72',
        ]);

        $credentials['email'] = $email = Str::lower($credentials['email']);
        $ip = $request->ip();

        if ($this->tooManyLoginAttempts(self::THROTTLE_PREFIX, $email, $ip)) {
            return back()->withInput(['email' => $email])->withErrors([
                'email' => $this->loginLockoutMessage(self::THROTTLE_PREFIX, $email, $ip),
            ]);
        }

        $guard = Auth::guard('trainer');
        if (! LocalTrainerDemo::canSignIn($email) || ! $guard->attempt($credentials)) {
            return back()->withInput(['email' => $email])->withErrors([
                'email' => $this->recordFailedLogin(self::THROTTLE_PREFIX, $email, $ip),
            ]);
        }

        $this->clearFailedLogins(self::THROTTLE_PREFIX, $email, $ip);
        $request->session()->regenerate();
        $request->session()->put('trainer.password_fingerprint', TrainerAuth::fingerprint($guard->user()->password));

        return redirect()->route('trainer.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('trainer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('trainer.login');
    }
}
