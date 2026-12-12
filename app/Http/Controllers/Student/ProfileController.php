<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Models\Category;
use App\Models\Setting;
use App\Rules\NotABreachedPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * The signed-in student's own account: the name and address the academy
     * writes to, and the two forms that change them.
     */
    public function edit()
    {
        $data['student'] = auth()->guard('student')->user();
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.profile.index')->with($data);
    }

    /**
     * Name, address and speciality. The password has its own form, so a change
     * there always asks for the current one.
     */
    public function update(Request $request)
    {
        $student = auth()->guard('student')->user();

        // The same rules the student met when they registered: a name and an
        // address of up to 191 characters, and an address nobody else holds.
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('students', 'email')->ignore($student->getKey()),
            ],
            'speciality' => 'nullable|string|max:191',
        ]);

        $emailChanged = $data['email'] !== $student->email;

        $student->fill($data);

        // A new address has not been proven yet. Clearing the mark is what
        // sends the student to the confirmation page instead of letting them
        // keep the access the old address earned.
        if ($emailChanged) {
            $student->email_verified_at = null;
        }

        $student->save();

        if ($emailChanged) {
            // The link carries a hash of the new address, so the one that was
            // already in an inbox for the old address stops working.
            $student->sendEmailVerificationNotification();

            return redirect()
                ->route('student.verification.notice')
                ->with('status', __('messages.profile.email_changed_verify'));
        }

        return redirect()
            ->route('student.profile.edit')
            ->with('profile_status', __('messages.profile.saved'));
    }

    /**
     * A new password, with the strength the registration form asks for, and
     * only for someone who can prove they are already signed in to this account.
     */
    public function updatePassword(Request $request)
    {
        $student = auth()->guard('student')->user();

        $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                'min:8',
                // Spelled out rather than left to the framework's Password
                // rule, whose messages are English whatever the page language
                // is. See validation.custom.password.regex.
                'regex:/\p{Ll}/u',
                'regex:/\p{Lu}/u',
                'regex:/\p{N}/u',
                'regex:/[\p{Z}\p{S}\p{P}]/u',
                // The same breach check the registration form makes, and the
                // last rule, so a password that fails a local rule never costs
                // a round trip to the service.
                new NotABreachedPassword(),
            ],
        ]);

        // Checked against the stored hash, never against a readable value.
        if (! Hash::check($request->input('current_password'), $student->password)) {
            return redirect()
                ->route('student.profile.edit')
                ->withErrors(['current_password' => __('messages.profile.current_password_wrong')]);
        }

        $student->update(['password' => Hash::make($request->input('password'))]);

        // The session carries the hash it was opened with, and StudentAuth
        // signs out a session whose value no longer matches the row. Putting
        // the new hash here is what keeps this session, and only this one.
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        return redirect()
            ->route('student.profile.edit')
            ->with('password_status', __('messages.profile.password_changed'));
    }
}
