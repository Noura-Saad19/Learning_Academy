<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class VerificationController extends Controller
{
    public function notice()
    {
        $data['student'] = auth()->guard('student')->user();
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
            abort(403, 'This verification link does not belong to that account.');
        }

        if (! $student->hasVerifiedEmail()) {
            $student->markEmailAsVerified();
        }

        // Sign them in: they have just proven they own the address, and they
        // may well have opened the link on another device.
        $request->session()->regenerate();
        auth()->guard('student')->login($student);
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        return redirect()->intended(route('student.enrollments'));
    }

    public function resend(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:191',
            'password' => 'required|string',
        ]);

        $student = Student::where('email', $data['email'])->first();

        // Only when the password matches, so this cannot be used to send mail
        // to an address the visitor does not control. The answer is the same
        // either way, so it does not tell anyone whether the address exists.
        if ($student !== null
            && $student->password !== null
            && ! $student->hasVerifiedEmail()
            && Hash::check($data['password'], $student->password)) {
            $student->sendEmailVerificationNotification();
        }

        return back()->with('status', 'If that address still needs verifying, we sent a new link.');
    }
}
