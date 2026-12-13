<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\ValidatesInArea;
use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Http\Requests\Student\ForgotPasswordRequest;
use App\Mail\StudentResetPassword;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * A student who has forgotten their password sets a new one from a link we
 * email them, which is the only way back in: the address is already registered,
 * so registering again is refused.
 *
 * The link is built like the verification link (signed, expiring, tied to the
 * account), with one addition: the hash in it covers the password currently on
 * the row. Setting a new password changes that hash, so the link dies as soon
 * as it has been used.
 */
class PasswordResetController extends Controller
{
    use ValidatesInArea;

    /**
     * The answer to every request, whether or not that address has an account,
     * so this form cannot be used to work out which addresses are registered.
     */
    public const GENERIC_ANSWER = 'If that address belongs to an account, we sent it a link to set a new password. The link works once and expires in an hour.';

    public function requestForm()
    {
        return view('student.auth.forgot-password')->with($this->siteData());
    }

    public function sendLink(ForgotPasswordRequest $request)
    {
        $data = $request->validated();

        $student = Student::where('email', $data['email'])->first();

        // A row created by an enrolment request has no password to replace; its
        // owner registers instead, which is the flow that sets one.
        if ($student !== null && $student->password !== null) {
            try {
                Mail::to($student->email)->send(new StudentResetPassword($student));
            } catch (\Throwable $e) {
                // Said nothing about on the page: the answer has to stay the
                // same for every address, or a mail outage would turn this
                // form into a way to test which addresses exist.
                Log::error('Student password reset mail did not go out', [
                    'student_id' => $student->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return back()->with('student_status', self::GENERIC_ANSWER);
    }

    /**
     * The form that asks for the new password. The page posts back to its own
     * signed address, so the signature and the expiry are checked again when
     * the password is actually changed.
     */
    public function resetForm(Request $request, $id, $hash)
    {
        return view('student.auth.reset-password', [
            'student' => $this->studentForLink($id, $hash),
            'action' => $request->fullUrl(),
        ])->with($this->siteData());
    }

    public function updatePassword(Request $request, $id, $hash)
    {
        $student = $this->studentForLink($id, $hash);

        // The same policy as registration, so a reset cannot be used to get a
        // weaker password than the form would have accepted.
        //
        // This stays a check in the controller rather than a form request: the
        // link is read before the field is, so a link that does not belong to
        // the account answers 403 instead of showing password errors.
        $data = $this->validateIn('student', $request, [
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ]);

        $student->password = Hash::make($data['password']);

        // Opening the link proved they own the address, so it counts as
        // confirmed even if they never used the verification email.
        if (! $student->hasVerifiedEmail()) {
            $student->email_verified_at = now();
        }

        // Drops any "remember me" cookie left on another device.
        $student->setRememberToken(Str::random(60));
        $student->save();

        // A fresh session id, and the password hash this session was opened
        // with, so every other session for this account is signed out on its
        // next request.
        $request->session()->regenerate();
        auth()->guard('student')->login($student);
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->password);

        return redirect(route('student.enrollments'))
            ->with('student_status', __('messages.password.reset_done'));
    }

    /**
     * The student a signed link points at, or a refusal. The signed middleware
     * has already checked the signature and the expiry; this checks that the
     * link was made for this account and that the password has not changed
     * since, which is what makes it single use.
     */
    private function studentForLink($id, $hash): Student
    {
        $student = Student::findOrFail($id);

        if ($student->password === null
            || ! hash_equals((string) $hash, $student->passwordResetHash())) {
            abort(403, 'This password link does not belong to that account, or it has already been used.');
        }

        return $student;
    }

    /**
     * The front-end header and footer read the site settings and the category
     * menu, so these pages pass them the same way the other student pages do.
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
