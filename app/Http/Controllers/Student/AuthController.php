<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Student;
use App\Rules\NotABreachedPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ThrottlesLogins;

    /**
     * Namespace for this form's attempts, so a lock on the student login says
     * nothing about the admin login.
     */
    private const THROTTLE_PREFIX = 'student-login';

    public function login()
    {
        return view('student.auth.login')->with($this->siteData());
    }

    public function doLogin(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:191',
            'password' => 'required|string',
        ]);

        $email = $data['email'];
        $ip = $request->ip();

        // Five failed attempts from one IP for one address locks the pair for
        // fifteen minutes. Checked before the password, so guessing gains
        // nothing once the lock is on.
        if ($this->tooManyLoginAttempts(self::THROTTLE_PREFIX, $email, $ip)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->loginLockoutMessage(self::THROTTLE_PREFIX, $email, $ip)]);
        }

        $credentials = [
            'email' => $email,
            'password' => $data['password'],
        ];

        if (! auth()->guard('student')->attempt($credentials)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->recordFailedLogin(self::THROTTLE_PREFIX, $email, $ip)]);
        }

        // The password was right, so the attempts go. This also covers a
        // student whose address is still unproven: they know their password and
        // must not be counted as somebody guessing.
        $this->clearFailedLogins(self::THROTTLE_PREFIX, $email, $ip);

        $student = auth()->guard('student')->user();

        // Right password, unproven address: no session for them yet.
        if (! $student->hasVerifiedEmail()) {
            auth()->guard('student')->logout();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('messages.student.verify_first')]);
        }

        // A new session id on sign-in, and the password hash this session is
        // opened with: a reset from another device changes the hash, and this
        // session is signed out on its next request instead of lingering.
        $request->session()->regenerate();
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        return redirect()->intended(route('student.enrollments'));
    }

    public function register()
    {
        return view('student.auth.register')->with($this->siteData());
    }

    public function store(Request $request)
    {
        // A new password has to hold up to guessing: at least eight characters
        // with an upper and a lower case letter, a number and a symbol, and it
        // must not be one that has already turned up in a data breach. Signing
        // in is deliberately left alone, so accounts that were made before
        // these rules can still log in with the password they already have.
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                'min:8',
                // The four shape rules, spelled out instead of left to the
                // framework's Password rule: that rule writes its own messages
                // in English, whatever language the page is in. The sentence a
                // visitor sees comes from validation.custom.password.regex.
                'regex:/\p{Ll}/u',
                'regex:/\p{Lu}/u',
                'regex:/\p{N}/u',
                'regex:/[\p{Z}\p{S}\p{P}]/u',
                // Last, so a password that fails a local rule never costs a
                // round trip to the breach service.
                new NotABreachedPassword(),
            ],
        ]);

        $student = Student::where('email', $data['email'])->first();

        // A verified account belongs to whoever proved that address, so it
        // cannot be registered again. A row that was never verified (created
        // by an enrollment request, or by a registration that was abandoned)
        // can be picked up: the password is replaced and a new link goes out,
        // and nothing on the row is readable until the address is proven.
        if ($student !== null && $student->hasVerifiedEmail()) {
            return back()
                ->withInput($request->only('email', 'name'))
                ->withErrors(['email' => __('messages.student.account_exists')]);
        }

        if ($student === null) {
            $student = Student::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
        } else {
            $student->update(['password' => Hash::make($data['password'])]);
        }

        $student->sendEmailVerificationNotification();

        return redirect(route('student.verification.notice'))
            ->with('status', __('messages.student.verification_sent', ['email' => $student->email]));
    }

    public function logout()
    {
        auth()->guard('student')->logout();

        return redirect(route('student.login'));
    }

    /**
     * The front-end header and footer read the site settings and the category
     * menu, so the student pages pass them the same way the front pages do.
     *
     * @return array
     */
    private function siteData()
    {
        return [
            'Category' => Category::select('id', 'name')->get(),
            'setting' => Setting::select('logo', 'favicon')->first(),
            'set' => Setting::first(),
        ];
    }
}
