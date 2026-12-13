<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Http\Requests\Student\ResendVerificationRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class VerificationController extends Controller
{
    public function notice(Request $request)
    {
        $student = auth()->guard('student')->user();

        // The address the link went to. Someone who has just registered, or
        // just asked for a new link, is not signed in yet, so the guard is
        // empty and the session is the only place that knows the address. A
        // signed-in student is the fallback, for a page opened directly.
        $remembered = $request->session()->get(StudentAuth::SESSION_VERIFY_EMAIL);

        $data['student'] = $student;
        $data['verifyEmail'] = $remembered ?? ($student !== null ? $student->email : '');
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.auth.verify')->with($data);
    }

    /**
     * The link is signed, so opening it proves the address. The hash in the URL
     * ties the link to this account's current email.
     */
    public function verify(Request $request, $id, $hash)
    {
        $student = Student::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($student->getEmailForVerification()))) {
            abort(403, __('messages.student.link_mismatch'));
        }

        if (! $student->hasVerifiedEmail()) {
            $student->markEmailAsVerified();
        }

        // Sign them in: they have just proven they own the address, and they
        // may well have opened the link on another device.
        $request->session()->regenerate();
        auth()->guard('student')->login($student);
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        // The address has been proven, so the page that names it is behind us.
        $request->session()->forget(StudentAuth::SESSION_VERIFY_EMAIL);

        // Back to the course they were looking at when they registered, so the
        // request they came to make is one click away. The remembered course is
        // taken out of the session either way, so it is used once.
        $intended = $request->session()->pull(StudentAuth::INTENDED_COURSE);

        if ($intended !== null) {
            $course = Course::active()->find($intended);

            if ($course !== null) {
                return redirect()->route('front.show', [$course->category_id, $course->id]);
            }
        }

        return redirect()->intended(route('student.enrollments'));
    }

    public function resend(ResendVerificationRequest $request)
    {
        $data = $request->validated();

        $student = Student::where('email', $data['email'])->first();

        // Only when the password matches, so this cannot be used to send mail
        // to an address the visitor does not control. The answer is the same
        // either way, so it does not tell anyone whether the address exists.
        if ($student !== null
            && $student->password !== null
            && ! $student->hasVerifiedEmail()
            && Hash::check($data['password'], $student->password)) {
            $student->sendEmailVerificationNotification();

            // The page the visitor lands back on names this address, and they
            // are not signed in, so it is kept where that page can read it.
            $request->session()->put(StudentAuth::SESSION_VERIFY_EMAIL, $student->email);
        }

        return back()->with('status', __('messages.student.verification_resent'));
    }
}
