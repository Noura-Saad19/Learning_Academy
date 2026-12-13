<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Concerns\ValidatesInArea;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trainer\ForgotPasswordRequest;
use App\Http\Requests\Trainer\ResetLinkRequest;
use App\Models\Trainer;
use App\Notifications\TrainerResetPassword;
use App\Support\LocalTrainerDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class PasswordController extends Controller
{
    use ValidatesInArea;

    public function requestLink()
    {
        return view('trainer.forgot-password');
    }

    public function sendLink(ForgotPasswordRequest $request)
    {
        $email = Str::lower($request->validated()['email']);
        $broker = Password::broker('trainers');

        // Serialize token creation with use and password changes. Send only
        // after committing the token and do not expose eligibility to visitors.
        try {
            $delivery = DB::transaction(function () use ($email, $broker) {
                $trainer = Trainer::where('email', $email)->lockForUpdate()->first();
                if ($trainer && ! LocalTrainerDemo::isDemoEmail($email) && ! $broker->getRepository()->recentlyCreatedToken($trainer)) {
                    return [$trainer, $broker->createToken($trainer)];
                }
            }, 3);

            if ($delivery) {
                [$trainer, $token] = $delivery;
                $trainer->notify(new TrainerResetPassword($token));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route('trainer.password.request')
            ->with('trainer_status', __('trainer.flash.link_sent'));
    }

    public function showReset(ResetLinkRequest $request, string $token)
    {
        $data = $request->validated();
        $request->session()->put('trainer.password_reset', ['email' => Str::lower($data['email']), 'token' => $token]);

        // The page itself has a clean URL and never embeds the token or address.
        return redirect()->route('trainer.password.form')->header('Referrer-Policy', 'no-referrer');
    }

    public function form(Request $request)
    {
        if (! $request->session()->has('trainer.password_reset')) {
            return redirect()->route('trainer.password.request');
        }

        return response()->view('trainer.reset-password')->header('Cache-Control', 'no-store, private');
    }

    public function reset(Request $request)
    {
        $reset = $request->session()->get('trainer.password_reset');
        if (! $reset) {
            return redirect()->route('trainer.password.request');
        }

        // The reset session is read first and the field after it, so a form
        // that arrives without a session is sent to ask for a new link rather
        // than shown a password error. That order keeps the check here.
        $data = $this->validateIn('trainer', $request, ['password' => [
            'bail',
            'required',
            'string',
            'confirmed',
            // The rule class, not the broker facade this controller also uses.
            PasswordRule::defaults(),
        ]]);
        $broker = Password::broker('trainers');

        $changed = DB::transaction(function () use ($reset, $data, $broker) {
            $trainer = Trainer::where('email', $reset['email'])->lockForUpdate()->first();
            if (! $trainer || LocalTrainerDemo::isDemoEmail($reset['email']) || ! $broker->tokenExists($trainer, $reset['token'])) {
                return false;
            }

            $trainer->password = Hash::make($data['password']);
            $trainer->setRememberToken(Str::random(60));
            $trainer->save();
            $broker->deleteToken($trainer);

            return true;
        }, 3);

        $request->session()->forget('trainer.password_reset');
        if (! $changed) {
            return redirect()->route('trainer.password.request')->withErrors([
                'email' => 'This password link is invalid or has expired. Request a new one.',
            ], 'trainer');
        }

        return redirect()->route('trainer.login')->with('trainer_status', __('trainer.flash.password_saved'));
    }
}
